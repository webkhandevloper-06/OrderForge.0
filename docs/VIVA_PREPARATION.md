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
