param(
    [Parameter(Mandatory=$true)][string]$Base,
    [Parameter(Mandatory=$true)][string]$Scratch,
    [switch]$HardwareProbe,
    [string]$CapturePath
)
$ErrorActionPreference = 'Stop'
$browser = 'C:\Program Files\Google\Chrome\Application\chrome.exe'
if (!(Test-Path $browser)) { $browser = 'C:\Program Files (x86)\Microsoft\Edge\Application\msedge.exe' }
$profile = Join-Path $Scratch $(if ($HardwareProbe) { 'chromium-hardware' } else { 'chromium' })
$graphicsFlags = if ($HardwareProbe) { @('--disable-software-rasterizer') } else { @('--enable-unsafe-swiftshader','--use-angle=swiftshader') }
$arguments = @('--headless=new','--remote-debugging-port=0',
    ('--user-data-dir="{0}"' -f $profile),'--no-first-run','--disable-background-networking','about:blank'
    ) + $graphicsFlags
$process = Start-Process -FilePath $browser -ArgumentList $arguments -WindowStyle Hidden -PassThru
$socket = [Net.WebSockets.ClientWebSocket]::new()
$nextId = 0
$script:browserErrors = [Collections.Generic.List[string]]::new()

function Send-Cdp([string]$method, [hashtable]$arguments = @{}) {
    $script:nextId++
    $id = $script:nextId
    $payload = @{id=$id;method=$method;params=$arguments} | ConvertTo-Json -Depth 12 -Compress
    $bytes = [Text.Encoding]::UTF8.GetBytes($payload)
    $deadline = [Threading.CancellationTokenSource]::new(15000)
    try {
        $socket.SendAsync([ArraySegment[byte]]::new($bytes),[Net.WebSockets.WebSocketMessageType]::Text,$true,$deadline.Token).GetAwaiter().GetResult() | Out-Null
        $buffer = [byte[]]::new(65536)
        while ($true) {
            $message = [IO.MemoryStream]::new()
            do {
                $chunk = $socket.ReceiveAsync([ArraySegment[byte]]::new($buffer),$deadline.Token).GetAwaiter().GetResult()
                if ($chunk.MessageType -eq [Net.WebSockets.WebSocketMessageType]::Close) { throw 'Browser disconnected.' }
                $message.Write($buffer,0,$chunk.Count)
            } until ($chunk.EndOfMessage)
            $response = [Text.Encoding]::UTF8.GetString($message.ToArray()) | ConvertFrom-Json
            $message.Dispose()
            if ($response.method -eq 'Runtime.exceptionThrown') {
                $script:browserErrors.Add([string]$response.params.exceptionDetails.exception.description)
            }
            if ($response.method -eq 'Log.entryAdded' -and $response.params.entry.level -eq 'error') {
                $script:browserErrors.Add([string]$response.params.entry.text)
            }
            if ($response.id -eq $id) {
                if ($response.error) { throw "$method failed: $($response.error.message)" }
                return $response.result
            }
        }
    } finally { $deadline.Dispose() }
}

function Evaluate([string]$expression) {
    $result = Send-Cdp 'Runtime.evaluate' @{expression=$expression;returnByValue=$true;awaitPromise=$true}
    if ($result.exceptionDetails) { throw "Browser evaluation failed: $($result.exceptionDetails.text)" }
    return $result.result.value
}

function Wait-For([string]$condition) {
    for ($attempt=0; $attempt -lt 35; $attempt++) {
        if (Evaluate $condition) { return }
        Start-Sleep -Milliseconds 200
    }
    throw "Browser condition timed out: $condition"
}

function Assert-Browser([bool]$result,[string]$label) {
    if (!$result) { throw "Browser check failed: $label" }
    Write-Output "PASS browser $label"
}

function Navigate([string]$path) {
    $previous = Evaluate 'performance.timeOrigin'
    Send-Cdp 'Page.navigate' @{url="$Base$path"} | Out-Null
    $jsonUrl = ConvertTo-Json "$Base$path" -Compress
    Wait-For "location.href === $jsonUrl && performance.timeOrigin !== $previous && document.readyState === 'complete'"
}

function Capture([string]$name) {
    if (!$CapturePath) { return }
    Evaluate 'document.fonts.ready.then(()=>true)' | Out-Null
    $shot = Send-Cdp 'Page.captureScreenshot' @{format='png';fromSurface=$true}
    [IO.File]::WriteAllBytes((Join-Path $CapturePath "$name.png"),[Convert]::FromBase64String($shot.data))
}

try {
    $portFile = Join-Path $profile 'DevToolsActivePort'
    for ($attempt=0; $attempt -lt 50 -and !(Test-Path $portFile); $attempt++) { Start-Sleep -Milliseconds 150 }
    $port = (Get-Content $portFile)[0]
    $targets = Invoke-RestMethod "http://127.0.0.1:$port/json/list"
    $target = $targets | Where-Object type -eq 'page' | Select-Object -First 1
    $socket.ConnectAsync([Uri]$target.webSocketDebuggerUrl,[Threading.CancellationToken]::None).GetAwaiter().GetResult() | Out-Null
    Send-Cdp 'Page.enable' | Out-Null
    Send-Cdp 'Runtime.enable' | Out-Null
    Send-Cdp 'Log.enable' | Out-Null
    Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=1440;height=900;deviceScaleFactor=1;mobile=$false} | Out-Null
    Navigate '/'
    if ($HardwareProbe) {
        $gpu = Evaluate '(()=>{const gl=document.createElement("canvas").getContext("webgl2",{failIfMajorPerformanceCaveat:true});return gl?.getParameter(gl.getExtension("WEBGL_debug_renderer_info")?.UNMASKED_RENDERER_WEBGL ?? gl.RENDERER) ?? "";})()'
        if (!$gpu -or $gpu -match 'SwiftShader|Software|llvmpipe|Basic Render') {
            Write-Output 'MEASURE hardware WebGL unavailable with the software rasterizer disabled'
            return
        }
        Write-Output "MEASURE hardware renderer $gpu"
    }
    Assert-Browser (Evaluate 'document.querySelector("h1").textContent === "From Order to Production." && document.querySelectorAll(".beat").length === 4') 'desktop landing and four beats'
    Assert-Browser (Evaluate 'document.documentElement.scrollWidth <= document.documentElement.clientWidth') 'desktop landing fits viewport'
    foreach ($script in @('landing.js','app.js','theme.js','analytics.js')) {
        $jsonPath = ConvertTo-Json "/assets/$script" -Compress
        $source = Evaluate "fetch($jsonPath).then(response=>response.text())"
        $parsed = Send-Cdp 'Runtime.compileScript' @{expression=$source;sourceURL=$script;persistScript=$false}
        Assert-Browser (!$parsed.exceptionDetails) "$script syntax"
    }
    Wait-For 'document.querySelector("#stage").classList.contains("has-scene")'
    Assert-Browser (Evaluate 'document.querySelector("canvas").width > 0 && window.ScrollTrigger.getAll().length === 1') 'Three.js renderer and ScrollTrigger initialized'
    Capture '01-landing'
    Assert-Browser (Evaluate 'performance.getEntriesByType("resource").every(entry=>new URL(entry.name).origin === location.origin)') 'landing dependencies load from the local origin'
    Evaluate 'document.querySelector("a[href=\"#inventory\"].cta").click(); true' | Out-Null
    Wait-For 'scrollY > 400 && window.ScrollTrigger.getAll()[0].progress > 0'
    Assert-Browser (Evaluate 'document.querySelector(".visual").getBoundingClientRect().top < 100') 'workflow CTA scrolls and advances pinned scene'
    $frames = Evaluate 'new Promise(resolve=>{let count=0;const start=performance.now();const step=now=>{count++;window.scrollBy(0,4);if(now-start<1500)requestAnimationFrame(step);else resolve(Math.round(1000*count/(now-start)));};requestAnimationFrame(step);})'
    $mode = if ($HardwareProbe) { 'hardware' } else { 'software' }
    Write-Output "MEASURE browser $mode scroll RAF $frames fps"
    if ($HardwareProbe) { return }
    Evaluate 'document.querySelector("canvas").getContext("webgl2").getExtension("WEBGL_lose_context").loseContext(); true' | Out-Null
    Wait-For '!document.querySelector("#stage").classList.contains("has-scene")'
    Assert-Browser (Evaluate 'getComputedStyle(document.querySelector(".fallback-machine")).visibility === "visible"') 'WebGL context loss shows static fallback'
    Send-Cdp 'Emulation.setEmulatedMedia' @{features=@(@{name='prefers-reduced-motion';value='reduce'})} | Out-Null
    Navigate '/'
    Assert-Browser (Evaluate '!document.querySelector("canvas") && !window.gsap && matchMedia("(prefers-reduced-motion: reduce)").matches') 'reduced motion skips WebGL and animation libraries'
    Send-Cdp 'Emulation.setEmulatedMedia' @{features=@()} | Out-Null
    Navigate '/'
    Wait-For 'document.querySelector("#stage").classList.contains("has-scene")'
    Evaluate 'document.querySelector("#scene-toggle").click();true' | Out-Null
    Assert-Browser (Evaluate '!document.querySelector("canvas") && document.querySelector("#scene-toggle").textContent === "Enable 3D"') 'manual lightweight switch stops the renderer'
    Navigate '/'
    Assert-Browser (Evaluate '!document.querySelector("canvas") && !window.gsap') 'manual lightweight mode survives reload'
    Evaluate 'document.querySelector("#scene-toggle").click();true' | Out-Null
    Wait-For 'document.querySelector("#stage").classList.contains("has-scene")'
    Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=390;height=844;deviceScaleFactor=1;mobile=$true} | Out-Null
    Navigate '/'
    Assert-Browser (Evaluate '!document.querySelector("canvas") && document.documentElement.scrollWidth <= innerWidth && document.querySelector(".site-header nav").offsetHeight > 0') 'mobile static landing and navigation'
    Evaluate 'document.querySelector(".cta-primary").click(); true' | Out-Null
    Wait-For 'location.search === "?page=login" && document.querySelector(".login-form")'
    Assert-Browser (Evaluate 'document.documentElement.scrollWidth <= innerWidth') 'login CTA and mobile layout'
    Assert-Browser (Evaluate 'document.documentElement.dataset.theme === "dark" && document.querySelector("[data-theme-toggle]").ariaChecked === "true"') 'login defaults to dark'
    Evaluate 'document.querySelector("[data-theme-toggle]").click();true' | Out-Null
    Navigate '/?page=login'
    Assert-Browser (Evaluate 'document.documentElement.dataset.theme === "light" && document.querySelector("[data-theme-toggle]").ariaChecked === "false"') 'login light theme persists on reload'
    Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=1440;height=900;deviceScaleFactor=1;mobile=$false} | Out-Null
    Capture '02-sign-in'
    Assert-Browser (Evaluate 'getComputedStyle(document.documentElement).colorScheme.includes("light") && getComputedStyle(document.querySelector("#login-password")).backgroundColor === "rgb(255, 255, 255)"') 'light sign-in uses white native inputs'
    Send-Cdp 'Emulation.setAutoDarkModeOverride' @{enabled=$true} | Out-Null
    $sample = Send-Cdp 'Page.captureScreenshot' @{format='png';fromSurface=$true}
    Add-Type -AssemblyName System.Drawing
    $stream = [IO.MemoryStream]::new([Convert]::FromBase64String($sample.data))
    $image = [Drawing.Bitmap]::new($stream)
    try {
        $pixel = $image.GetPixel(5,10)
        Assert-Browser ($pixel.R -ge 245 -and $pixel.G -ge 245 -and $pixel.B -ge 245) 'light top bar stays white under Chromium auto darkening'
    } finally { $image.Dispose(); $stream.Dispose() }
    Send-Cdp 'Emulation.setAutoDarkModeOverride' @{enabled=$false} | Out-Null
    Assert-Browser (Evaluate 'document.querySelector("[data-password-toggle]").click();document.querySelector("#login-password").type === "text"') 'password visibility toggles'
    Evaluate 'document.querySelector("[data-password-toggle]").click();true' | Out-Null
    Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=390;height=844;deviceScaleFactor=1;mobile=$true} | Out-Null
    $password = ConvertTo-Json $env:ORDERFORGE_TEST_PASSWORD -Compress
    Evaluate "document.querySelector('[name=username]').value='test_admin';document.querySelector('[name=password]').value=$password;document.querySelector('.login-form button[name=action]').click();true" | Out-Null
    Wait-For 'location.search === "?page=dashboard" && document.querySelector(".metrics")'
    Assert-Browser (Evaluate 'document.body.textContent.includes("\u20b91,69,100") && document.documentElement.scrollWidth <= innerWidth') 'mobile dashboard populated and INR formatted'
    Assert-Browser (Evaluate 'document.querySelector(".menu-toggle").click();document.querySelector(".sidebar").classList.contains("open")') 'mobile sidebar toggle'
    Wait-For 'document.querySelector(".sidebar").getBoundingClientRect().left >= -1'
    Capture '10-mobile-navigation'
    $links = Evaluate 'Array.from(document.querySelectorAll(".sidebar nav a"),link=>link.search)'
    Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=820;height=1000;deviceScaleFactor=1;mobile=$false} | Out-Null
    Navigate '/?page=dashboard'
    Assert-Browser (Evaluate 'document.documentElement.scrollWidth <= document.documentElement.clientWidth && !document.querySelector("#main-content").inert') 'tablet layout fits and clears mobile navigation state'
    Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=1440;height=900;deviceScaleFactor=1;mobile=$false} | Out-Null
    foreach ($theme in @('light','dark')) {
        foreach ($width in @(1920,1440,1366,1024,768,390)) {
            Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=$width;height=900;deviceScaleFactor=1;mobile=($width -eq 390)} | Out-Null
            Assert-Browser (Evaluate 'document.documentElement.scrollWidth <= document.documentElement.clientWidth') "$theme dashboard fits $width px"
        }
        Send-Cdp 'Emulation.setDeviceMetricsOverride' @{width=1440;height=900;deviceScaleFactor=1;mobile=$false} | Out-Null
        foreach ($link in $links) {
            Navigate "/$link"
            Assert-Browser (Evaluate "document.documentElement.dataset.theme === '$theme' && !!document.querySelector('.content h1') && document.documentElement.scrollWidth <= document.documentElement.clientWidth && getComputedStyle(document.querySelector('.topbar')).backgroundColor === '$(@{light='rgb(255, 255, 255)';dark='rgb(16, 23, 34)'}[$theme])'") "$theme theme on $link"
            switch ("$theme/$link") {
                'light/?page=dashboard' { Capture '03-dashboard-light' }
                'dark/?page=dashboard' { Capture '04-dashboard-dark' }
                'light/?page=products' { Capture '05-products-light' }
                'dark/?page=products' { Capture '06-products-dark' }
                'dark/?page=production' { Capture '08-production' }
                'dark/?page=inventory' { Capture '09-inventory' }
            }
            Capture "$theme-$($link -replace '^\?page=','')"
        }
        if ($theme -eq 'light') { Evaluate 'document.querySelector("[data-theme-toggle]").click(); true' | Out-Null }
    }
    Assert-Browser ($links.Count -eq 11) 'all eleven sidebar links navigated in both themes'
    Navigate '/?page=products'
    Assert-Browser (Evaluate 'document.querySelector(".entry-panel input[name=sku]").offsetWidth > 0 && document.querySelector(".stock-value").textContent.trim().length > 0 && document.querySelector(".row-actions a").offsetWidth > 0') 'products form, inventory badges and table actions render'
    Evaluate 'document.querySelector(".row-actions button").click();true' | Out-Null
    Assert-Browser (Evaluate 'document.querySelector("#confirm-dialog").open && document.querySelector("#confirm-message").textContent.length > 0') 'themed destructive confirmation opens'
    Evaluate 'document.querySelector("#confirm-dialog button[value=cancel]").click();true' | Out-Null
    Assert-Browser (Evaluate '!document.querySelector("#confirm-dialog").open && location.search === "?page=products"') 'confirmation cancel preserves the page'
    Navigate '/?page=categories'
    Evaluate 'document.querySelector(".entry-panel input[name=name]").value="Temporary UI check";document.querySelector(".entry-panel button[value=save]").click();true' | Out-Null
    Wait-For 'Array.from(document.querySelectorAll("tbody td")).some(cell=>cell.textContent==="Temporary UI check")'
    Evaluate 'Array.from(document.querySelectorAll("tbody tr")).find(row=>row.cells[0].textContent==="Temporary UI check").querySelector("button[value=delete]").click();true' | Out-Null
    Evaluate 'document.querySelector("#confirm-dialog button[value=confirm]").click();true' | Out-Null
    Wait-For 'document.querySelector(".toast")?.textContent.includes("Record deleted.")'
    Assert-Browser (Evaluate '!Array.from(document.querySelectorAll("tbody td")).some(cell=>cell.textContent==="Temporary UI check")') 'confirmation sends the original delete action'
    Navigate '/?page=dashboard'
    Assert-Browser (Evaluate 'Array.from(document.querySelectorAll(".bar")).some(bar=>bar.getBoundingClientRect().height>0) && document.querySelector(".chart").textContent.includes("\u20b91,20,000")') 'chart has scaled bars and exact INR labels'
    Wait-For 'document.querySelector("[data-count][data-format=money]").textContent === "\u20b91,69,100"'
    Assert-Browser (Evaluate 'document.querySelectorAll("[data-count]").length === 6 && document.querySelector("[data-count][data-format=money]").textContent === "\u20b91,69,100"') 'six KPI counters reach exact values including INR'
    foreach ($theme in @('dark','light')) {
        foreach ($mode in @('bar','line','area','donut')) {
            Evaluate "{const modeSelect=document.querySelector('[data-chart-mode]');modeSelect.value='$mode';modeSelect.dispatchEvent(new Event('change'));true}" | Out-Null
            Assert-Browser (Evaluate "document.querySelector('[data-sales-chart]').dataset.chartType === '$mode' && document.documentElement.dataset.theme === '$theme'") "$theme chart selector $mode without navigation"
        }
        if ($theme -eq 'dark') { Evaluate 'document.querySelector("[data-theme-toggle]").click();true' | Out-Null }
    }
    Assert-Browser (Evaluate 'document.querySelector(".donut-legend").textContent.includes("\u20b91,20,000") && document.querySelector(".donut-ring").style.backgroundImage.includes("conic-gradient")') 'donut represents real monthly values'
    Navigate '/?page=reports'
    Assert-Browser (Evaluate 'document.querySelector("[data-chart-mode]").value === "donut"') 'chart mode persists across routes and reload'
    Evaluate 'document.querySelector("[data-chart-mode]").value="area";document.querySelector("[data-chart-mode]").dispatchEvent(new Event("change"));true' | Out-Null
    Wait-For '!document.querySelector(".chart-wrapper").hidden'
    Evaluate 'document.querySelectorAll(".bar-column").item(4).focus();true' | Out-Null
    Send-Cdp 'Input.dispatchKeyEvent' @{type='keyDown';key='Tab';code='Tab';windowsVirtualKeyCode=9} | Out-Null
    Send-Cdp 'Input.dispatchKeyEvent' @{type='keyUp';key='Tab';code='Tab';windowsVirtualKeyCode=9} | Out-Null
    Assert-Browser (Evaluate 'document.activeElement === document.querySelector(".bar-column:last-child")') 'keyboard reaches final chart month'
    Wait-For 'Number(getComputedStyle(document.querySelector(".bar-column:last-child .chart-tooltip")).opacity) >= .95'
    Assert-Browser (Evaluate 'document.querySelector(".bar-column:last-child").getAttribute("aria-label").includes("\u20b91,20,000") && getComputedStyle(document.querySelector(".chart-area")).display !== "none"') 'keyboard tooltip preserves exact amount and area is visible'
    Send-Cdp 'Emulation.setEmulatedMedia' @{features=@(@{name='prefers-reduced-motion';value='reduce'})} | Out-Null
    Navigate '/?page=dashboard'
    Assert-Browser (Evaluate 'document.querySelector("[data-count][data-format=money]").textContent === "\u20b91,69,100" && getComputedStyle(document.querySelector(".metric")).animationName === "none"') 'reduced motion shows final KPI values without entry animation'
    Send-Cdp 'Emulation.setEmulatedMedia' @{features=@()} | Out-Null
    Evaluate 'localStorage.setItem("orderforge-sales-chart","donut");var original=document.querySelector("[data-sales-chart]");var empty=original.cloneNode(true);empty.querySelectorAll("[data-revenue]").forEach(el=>el.dataset.revenue="0");empty.querySelector(".chart-path").remove();empty.querySelector(".sales-donut").replaceChildren();original.replaceWith(empty);var analytics=document.createElement("script");analytics.src="/assets/analytics.js";document.head.append(analytics);true' | Out-Null
    Wait-For 'document.querySelector(".donut-center")?.textContent === "No revenue"'
    Assert-Browser (Evaluate '!document.querySelector(".donut-legend") && !document.querySelector(".sales-donut").hidden') 'zero revenue donut displays an empty state without artificial segments'
    Evaluate 'localStorage.removeItem("orderforge-sales-chart");true' | Out-Null
    Navigate '/?page=dashboard'
    Assert-Browser (Evaluate 'document.querySelector(".desktop-menu").click();document.querySelector(".sidebar").getBoundingClientRect().width === 60 && document.querySelector(".sidebar nav a .icon").getBoundingClientRect().width > 0') 'desktop sidebar collapses to an icon rail'
    Navigate '/?page=new-order'
    Assert-Browser (Evaluate 'document.querySelector("#add-line").click();document.querySelectorAll(".order-line").length === 2') 'dynamic order row'
    Evaluate 'const select=document.querySelector(".order-line select");select.selectedIndex=1;select.dispatchEvent(new Event("change",{bubbles:true}));true' | Out-Null
    Wait-For '!document.querySelector(".order-line").ariaBusy'
    Assert-Browser (Evaluate 'document.querySelector("#order-units").textContent === "1" && document.querySelector(".line-preview").textContent.includes("produce")') 'live preview arithmetic and AJAX'
    Assert-Browser (Evaluate 'Number(document.querySelector("[data-preview=physical]").textContent)-Number(document.querySelector("[data-preview=reserved]").textContent)===Number(document.querySelector("[data-preview=available]").textContent)') 'physical, reserved and available preview agree'
    Assert-Browser (Evaluate 'Number(document.querySelector("#order-units").textContent) === Number(document.querySelector("#order-reserved").textContent)+Number(document.querySelector("#order-production").textContent) && document.querySelector("#order-allocation").classList.contains("has-units")') 'allocation visual matches the immediate summary totals'
    Evaluate 'document.querySelector("[name=customer]").selectedIndex=1;const rows=document.querySelectorAll(".order-line");rows[0].querySelector("input").value="100";rows[1].querySelector("input").value="4";rows[1].querySelector("select").selectedIndex=2;rows[1].querySelector("select").dispatchEvent(new Event("change",{bubbles:true}));true' | Out-Null
    Wait-For '!document.querySelectorAll(".order-line")[1].ariaBusy'
    Capture '07-order-creation'
    Navigate '/?page=production'
    $taskOrder = Evaluate 'document.querySelector("tbody a").search'
    Navigate "/$taskOrder"
    Assert-Browser (Evaluate 'document.querySelector(".workflow-steps [aria-current=step]")?.textContent === "Production"') 'order workflow reflects the actual production state'
    Capture '11-order-workflow'
    Navigate '/?page=catalogue-xml'
    Assert-Browser (Evaluate 'document.documentElement.tagName === "catalogue" && getComputedStyle(document.documentElement).display === "block"') 'catalogue XML stylesheet applied'
    Navigate '/?page=reports'
    $invoice = Evaluate 'document.querySelector("[data-filter] a[href*=\"page=invoice\"]").search'
    Navigate "/$invoice"
    Capture '12-invoice'
    Send-Cdp 'Emulation.setEmulatedMedia' @{media='print'} | Out-Null
    Assert-Browser (Evaluate 'getComputedStyle(document.querySelector(".sidebar")).display === "none" && document.querySelector(".invoice-total").textContent.includes("\u20b91,20,000.00")') 'print stylesheet and exact formatted invoice total'
    $pdf = Send-Cdp 'Page.printToPDF'
    Assert-Browser ($pdf.data.StartsWith('JVBERi0')) 'invoice rendered as PDF'
    Assert-Browser ($script:browserErrors.Count -eq 0) ('no browser console errors: '+($script:browserErrors -join ' | '))
} finally {
    $socket.Dispose()
    if (!$process.HasExited) {
        Stop-Process -InputObject $process
        $process.WaitForExit(5000) | Out-Null
    }
}
