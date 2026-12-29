---
paths:
  - '{routes/web.php,app/Http/Controllers/Admin/**,resources/js/admin/**}'
---

# Admin

## Keep admin role changes behind the web admin check
The Vue panel uses the web session and checks the admin role for every protected route. The Passport API permits ordinary users to edit their own profile, so that permission alone cannot authorize role changes. Keep role assignment on the admin routes.
