# Deployment guide

## Local XAMPP

Follow the root README installation instructions. The target path is `C:\xampp\htdocs\schoolassess_ug` and the browser installer is `http://localhost/schoolassess_ug/install.php`.

## Production readiness checklist

- Deploy behind HTTPS; enable secure session cookies.
- Use a dedicated database account with only required privileges.
- Move private application/config/storage files outside the document root where possible.
- Set production error display off and route logs to a protected location.
- Configure mail delivery, password reset token delivery and verified payment callbacks.
- Configure backups, retention, restore drills, monitoring and incident response.
- Conduct an independent penetration test and privacy/data-protection review.
- Verify all role permissions and tenant isolation with two or more real test tenants.
- Confirm school-specific curriculum and grading policy with authorized curriculum documentation.

This package is a development build and is not approved for production use until all acceptance gaps are resolved.
