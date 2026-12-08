import * as THREE from './vendor/three.module.min.js';

function beveledBlock() {
    const geometry = new THREE.BoxGeometry(1,1,1,3,3,3);
    const positions = geometry.getAttribute('position');
    const normals = geometry.getAttribute('normal');
    const point = new THREE.Vector3();
    const inner = new THREE.Vector3();
    const normal = new THREE.Vector3();
    for (let index = 0; index < positions.count; index++) {
        point.fromBufferAttribute(positions,index);
        inner.copy(point).clampScalar(-.45,.45);
        normal.subVectors(point,inner).normalize();
        point.copy(inner).addScaledVector(normal,.05);
        positions.setXYZ(index,point.x,point.y,point.z);
        normals.setXYZ(index,normal.x,normal.y,normal.z);
    }
    return geometry;
}

export function mount(stage, gsap, ScrollTrigger, Lenis) {
    const renderer = new THREE.WebGLRenderer({ antialias: true, alpha: true, powerPreference: 'low-power' });
    renderer.shadowMap.enabled = true;
    renderer.shadowMap.autoUpdate = false;
    renderer.shadowMap.type = THREE.PCFSoftShadowMap;
    renderer.toneMapping = THREE.ACESFilmicToneMapping;
    renderer.toneMappingExposure = 1.23;
    const scene = new THREE.Scene();
    const camera = new THREE.PerspectiveCamera(34, 1, 0.1, 60);
    const forge = new THREE.Group();
    scene.add(forge);

    const boxes = new Map();
    const boxGeometry = beveledBlock();
    const bright = new THREE.MeshStandardMaterial({ color: 0xb6c3ce, metalness: .83, roughness: .27 });
    const dark = new THREE.MeshStandardMaterial({ color: 0x293140, metalness: .62, roughness: .5 });
    const blue = new THREE.MeshStandardMaterial({ color: 0x327bb0, metalness: .55, roughness: .36, emissive: 0x0b3c60, emissiveIntensity: .26 });
    const amber = new THREE.MeshStandardMaterial({ color: 0xe89a4f, metalness: .58, roughness: .32, emissive: 0x6e2f0c, emissiveIntensity: .45 });
    const glass = new THREE.MeshStandardMaterial({ color: 0x18334b, metalness: .65, roughness: .18 });
    const crates = new THREE.MeshStandardMaterial({ color: 0x8f6648, metalness: .06, roughness: .73 });
    const rollerGeometry = new THREE.CylinderGeometry(.055,.055,.96,12,1);

    function part(parent, size, position, material) {
        if (!boxes.has(parent)) boxes.set(parent,new Map());
        const materials = boxes.get(parent);
        if (!materials.has(material)) materials.set(material,[]);
        const transform = new THREE.Matrix4().makeScale(...size);
        transform.setPosition(...position);
        materials.get(material).push(transform);
    }

    part(forge,[7.4,.30,3.5],[0,0,0],dark);
    part(forge,[7.45,.06,3.52],[0,.18,0],bright);
    for (const z of [-1.27,1.27]) {
        part(forge,[7.04,.16,.14],[0,.3,z],bright);
        for (let x = -3; x <= 3; x++) part(forge,[.09,.075,.10],[x,.39,z],dark);
    }
    part(forge,[7.02,.06,1.08],[0,.24,0],glass);
    for (const z of [-.53,.53]) part(forge,[7.02,.16,.09],[0,.36,z],dark);
    const rollers = new THREE.InstancedMesh(rollerGeometry,bright,32);
    const roller = new THREE.Matrix4().makeRotationX(Math.PI/2);
    for (let index = 0; index < rollers.count; index++) {
        roller.setPosition(-3.3+index*.21,.38,0);
        rollers.setMatrixAt(index,roller);
    }
    rollers.castShadow = true;
    rollers.receiveShadow = true;
    forge.add(rollers);
    for (const x of [-3.08,3.08]) for (const z of [-1.25,1.25]) part(forge,[.48,.32,.47],[x,-.24,z],dark);

    const stations = [];
    function station(x,z,signal) {
        const group = new THREE.Group();
        group.position.set(x,.45,z);
        forge.add(group);
        part(group,[1.34,.15,.93],[0,0,0],dark);
        part(group,[1.23,.08,.83],[0,.11,0],bright);
        part(group,[1.01,.05,.03],[0,.07,.48],signal);
        stations.push({ group, x, z });
        return group;
    }
    const intake = station(-2.65,0,blue);
    for (const x of [-.34,0,.34]) {
        part(intake,[.27,.44,.55],[x,.35,0],crates);
        part(intake,[.29,.05,.58],[x,.59,0],bright);
        part(intake,[.18,.075,.018],[x,.35,.279],blue);
    }
    const order = station(-1.94,-.95,blue);
    part(order,[.72,.11,.56],[0,.19,0],dark);
    part(order,[.55,.045,.35],[0,.26,0],blue);
    const production = station(0,0,amber);
    part(production,[1.19,.31,.76],[0,.31,0],glass);
    part(production,[.83,.17,.62],[0,.56,0],amber);
    for (const x of [-.57,.57]) part(production,[.12,.78,.68],[x,.57,0],bright);
    part(production,[1.27,.14,.72],[0,1.02,0],bright);
    part(production,[.36,.12,.32],[0,.89,0],amber);
    part(production,[.10,.16,.10],[.47,1.15,.19],amber);
    for (const x of [-.40,-.20,0,.20,.40]) part(production,[.105,.026,.036],[x,.975,.373],dark);
    const materials = station(.76,-.95,amber);
    for (const z of [-.25,0,.25]) part(materials,[.68,.16,.17],[0,.25,z],amber);
    const inspection = station(1.15,.91,blue);
    part(inspection,[.10,.62,.12],[-.36,.43,0],bright);
    part(inspection,[.10,.62,.12],[.36,.43,0],bright);
    part(inspection,[.82,.13,.25],[0,.75,0],dark);
    part(inspection,[.40,.035,.16],[0,.675,0],blue);
    part(inspection,[.46,.08,.49],[0,.24,0],crates);
    const dispatch = station(2.1,0,blue);
    part(dispatch,[.91,.43,.7],[0,.32,0],bright);
    part(dispatch,[.91,.055,.73],[0,.55,0],blue);
    for (const x of [-.29,.29]) part(dispatch,[.05,.485,.052],[x,.32,.362],dark);
    const billing = station(2.82,-.93,blue);
    part(billing,[.43,.68,.12],[0,.43,.1],dark);
    part(billing,[.55,.41,.085],[0,.68,.18],blue);
    part(billing,[.43,.27,.015],[0,.68,.23],glass);
    for (const y of [.62,.69,.76]) part(billing,[.22,.018,.016],[-.04,y,.243],blue);
    for (const [parent,materials] of boxes) {
        for (const [material,transforms] of materials) {
            const mesh = new THREE.InstancedMesh(boxGeometry,material,transforms.length);
            transforms.forEach((transform,index) => mesh.setMatrixAt(index,transform));
            mesh.castShadow = true;
            mesh.receiveShadow = true;
            parent.add(mesh);
        }
    }

    const ground = new THREE.Mesh(new THREE.PlaneGeometry(24,24), new THREE.ShadowMaterial({ opacity: .40 }));
    ground.rotation.x = -Math.PI / 2;
    ground.position.y = -.43;
    ground.receiveShadow = true;
    scene.add(ground);
    scene.add(new THREE.HemisphereLight(0xe1ebf5,0x202735,1.45));
    const key = new THREE.DirectionalLight(0xffeedb,2.9);
    key.position.set(-4,7,5);
    key.castShadow = true;
    Object.assign(key.shadow.camera,{ left:-6,right:6,top:5,bottom:-5,far:22 });
    key.shadow.mapSize.set(512,512);
    key.shadow.normalBias = .025;
    scene.add(key);
    const rim = new THREE.DirectionalLight(0x8fc7ff,1.55);
    rim.position.set(4,2,-3);
    scene.add(rim);

    const studio = new THREE.Scene();
    studio.background = new THREE.Color(0x62738b);
    const cards = new THREE.PlaneGeometry(1,1);
    for (const [position,scale,color] of [
        [[0,4,0],[7,3,1],0xe5f2ff], [[-3,1,2],[3,4,1],0x9ac9ff],
        [[4,2,-1],[4,2,1],0xffffff], [[0,1,-4],[6,2,1],0x30577f],
    ]) {
        const card = new THREE.Mesh(cards,new THREE.MeshBasicMaterial({ color, side: THREE.DoubleSide }));
        card.position.set(...position);
        card.scale.set(...scale);
        card.lookAt(0,0,0);
        studio.add(card);
    }
    const generator = new THREE.PMREMGenerator(renderer);
    const reflections = generator.fromScene(studio,.09, .1, 20, { size: 64 });
    scene.environment = reflections.texture;
    generator.dispose();
    cards.dispose();
    for (const card of studio.children) card.material.dispose();

    const pose = { angle: .50, elevation: 4.65, radius: 12.65, spread: 0, lift: 0 };
    let dirty = true;
    let frame = 0;
    let pointerX = 0;
    let pointerY = 0;
    let smoothX = 0;
    let smoothY = 0;
    let lost = false;
    let shadowSpread = -1;
    gsap.registerPlugin(ScrollTrigger);
    const lenis = new Lenis({ anchors: true });
    lenis.on('scroll',ScrollTrigger.update);
    const timeline = gsap.timeline({ defaults: { ease: 'none' }, onUpdate: () => { dirty = true; },
        scrollTrigger: { trigger: '#inventory', start: 'top bottom', endTrigger: '#workflow', end: 'center center', scrub: .65 } });
    timeline.to(pose,{ angle:1.28,elevation:4.7,radius:11.2,duration:1 })
        .to(pose,{ angle:.76,elevation:5.4,radius:14.8,spread:1,lift:1,duration:1 })
        .to(pose,{ angle:.39,elevation:4.4,radius:13.2,spread:0,lift:0,duration:1 });

    function resize() {
        const width = Math.max(1,stage.clientWidth);
        const height = Math.max(1,stage.clientHeight);
        renderer.setPixelRatio(Math.min(window.devicePixelRatio || 1,1.5,960/width,720/height));
        renderer.setSize(width,height,false);
        camera.aspect = width / height;
        camera.updateProjectionMatrix();
        dirty = true;
    }

    function render(time) {
        lenis.raf(time);
        const moving = Math.abs(pointerX-smoothX)+Math.abs(pointerY-smoothY) > .001;
        if (!lost && (dirty || moving)) {
            smoothX += (pointerX-smoothX)*.10;
            smoothY += (pointerY-smoothY)*.10;
            const angle = pose.angle + smoothX*.052;
            camera.position.set(Math.sin(angle)*pose.radius,pose.elevation + smoothY*.20,Math.cos(angle)*pose.radius);
            camera.lookAt(0,.53,0);
            for (const [index,{group,x,z}] of stations.entries()) {
                group.position.set(x*(1+pose.spread*.38),.45+pose.lift*(.34+index%3*.47),z*(1+pose.spread*.8));
            }
            if (Math.abs(pose.spread-shadowSpread) > .10 || (pose.spread === 0 && shadowSpread !== 0)) {
                renderer.shadowMap.needsUpdate = true;
                shadowSpread = pose.spread;
            }
            renderer.render(scene,camera);
            dirty = false;
        }
        frame = requestAnimationFrame(render);
    }

    const observer = new ResizeObserver(resize);
    const point = (event) => {
        if (event.pointerType === 'touch') return;
        pointerX = event.clientX/window.innerWidth*2-1;
        pointerY = event.clientY/window.innerHeight*2-1;
    };
    const visibility = () => {
        cancelAnimationFrame(frame);
        if (!document.hidden) {
            dirty = true;
            frame = requestAnimationFrame(render);
        }
    };
    const contextLost = (event) => {
        event.preventDefault();
        lost = true;
        stage.classList.remove('has-scene');
        renderer.domElement.hidden = true;
    };
    const contextRestored = () => {
        lost = false;
        dirty = true;
        shadowSpread = -1;
        renderer.domElement.hidden = false;
        stage.classList.add('has-scene');
    };
    renderer.domElement.addEventListener('webglcontextlost',contextLost);
    renderer.domElement.addEventListener('webglcontextrestored',contextRestored);
    stage.append(renderer.domElement);
    resize();
    render(performance.now());
    stage.classList.add('has-scene');
    observer.observe(stage);
    window.addEventListener('pointermove',point,{ passive:true });
    document.addEventListener('visibilitychange',visibility);
    return () => {
        cancelAnimationFrame(frame);
        observer.disconnect();
        window.removeEventListener('pointermove',point);
        document.removeEventListener('visibilitychange',visibility);
        timeline.scrollTrigger.kill();
        timeline.kill();
        lenis.destroy();
        stage.classList.remove('has-scene');
        renderer.domElement.remove();
        key.shadow.dispose();
        reflections.dispose();
        for (const [parent] of boxes) {
            for (const mesh of parent.children) {
                if (mesh.isInstancedMesh) mesh.dispose();
            }
        }
        boxGeometry.dispose();
        rollerGeometry.dispose();
        for (const material of [bright,dark,blue,amber,glass,crates,ground.material]) material.dispose();
        ground.geometry.dispose();
        renderer.dispose();
    };
}
