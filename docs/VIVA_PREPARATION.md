# Viva preparation

- **What makes OrderForge manufacturing-oriented?** Order shortages automatically create production tasks. Manufactured quantities increase physical stock and the specific order's reservation together.
- **Why use row locks?** Two transactions must read and modify the same available quantity serially. SELECT FOR UPDATE keeps the read and write consistent until commit.
- **How is repeating dispatch prevented?** The order status is locked and checked before mutation. An invoice also has a unique order ID.
- **What happens on cancellation?** Reservations are released. Already manufactured inventory remains physical stock. Outstanding production tasks close.
- **How does billing avoid rounding errors?** Store integer hundredths of INR, multiply and sum integers, and format only on output.
- **Where are matrices used?** Remaining production quantities multiplied by the recipe matrix give raw materials. First-half and second-half revenue matrices are added and transposed for chart series.
- **How is user input protected?** Server validation, prepared SQL values, escaped output, hash-verified passwords and CSRF tokens. Role checks are made on the server.
- **How do XML exports work?** XMLWriter escapes text and emits a stylesheet processing instruction consumed by the browser.
- **Why is public/ the document root?** Credentials, PHP internals and SQL remain outside Apache's served path.
- **Can the landing page open when MariaDB is offline?** The public route renders the template before session creation or database connection. The protected workspace still needs MariaDB.
- **How is repeated confirmation handled?** The form gives each submission a token. The database enforces that the same actor can use it only once, and a retry returns the existing order ID.
- **How does the spatial scene stay optional?** Mobile and reduced-motion visitors receive the CSS assembly. When supported, scroll progress drives the Three.js camera and stations through ScrollTrigger with Lenis. The story and links are regular HTML.
- **How do you reproduce the chair example?** The fictional NovaCraft seed creates a valid order reserving 20 of 50 Wooden Chairs. A new order for 100 reserves 30, plans 70, and generates an INR 120,000 invoice at dispatch.
