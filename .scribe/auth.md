# Authenticating requests

To authenticate requests, include an **`Authorization`** header with the value **`"Bearer {TOKEN}"`**.

All authenticated endpoints are marked with a `requires authentication` badge in the documentation below.

Dapatkan token dari <code>POST /api/v1/auth/google</code>, lalu kirim sebagai <code>Authorization: Bearer {TOKEN}</code>.
