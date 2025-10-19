# Authentication Package - Quick Start Checklist

## ✅ Implementation Checklist

Follow these steps in order to get your authentication system running:

### Phase 1: Setup (30 minutes)

- [ ] **1.1** Create all directories
  ```bash
  mkdir -p packages/Authentication/{Services,Guards,Providers,Controllers,Middleware,Models,database/migrations,routes,views}
  ```

- [ ] **1.2** Copy all code files from `IMPLEMENTATION_GUIDE.md` (Part 1)
  - [ ] Package.php
  - [ ] Services/AuthManager.php
  - [ ] Services/OTPService.php
  - [ ] Guards/GuardInterface.php
  - [ ] Guards/SessionGuard.php
  - [ ] Guards/TokenGuard.php
  - [ ] Providers/UserProvider.php

- [ ] **1.3** Copy all code files from `IMPLEMENTATION_GUIDE_PART2.md` (Part 2)
  - [ ] Controllers/LoginController.php
  - [ ] Controllers/RegisterController.php
  - [ ] Controllers/PasswordResetController.php
  - [ ] Controllers/OTPController.php
  - [ ] Middleware/AuthMiddleware.php
  - [ ] Middleware/GuestMiddleware.php

- [ ] **1.4** Configuration already created
  - [ ] config/auth.php ✅ (already exists)

### Phase 2: Database (15 minutes)

- [ ] **2.1** Run migrations in order:
  ```bash
  cd packages/Authentication/database/migrations

  mysql -u root -p your_database < create_users_table.sql
  mysql -u root -p your_database < create_password_resets_table.sql
  mysql -u root -p your_database < create_otp_verifications_table.sql
  mysql -u root -p your_database < create_personal_access_tokens_table.sql
  ```

- [ ] **2.2** Verify tables created:
  ```bash
  mysql -u root -p your_database -e "SHOW TABLES;"
  ```
  Should show: users, password_resets, otp_verifications, personal_access_tokens

- [ ] **2.3** Insert test user (optional):
  ```sql
  INSERT INTO users (name, email, phone, password, created_at, updated_at)
  VALUES (
    'Test User',
    'test@example.com',
    '+1234567890',
    '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', -- password: 'password'
    NOW(),
    NOW()
  );
  ```

### Phase 3: Configuration (10 minutes)

- [ ] **3.1** Add to `.env`:
  ```env
  # Authentication
  AUTH_GUARD=web
  REGISTRATION_ENABLED=true
  EMAIL_VERIFICATION=true
  AUTO_LOGIN_AFTER_REGISTRATION=false

  # OTP
  OTP_DEFAULT_CHANNEL=email
  OTP_EMAIL_FROM=noreply@yourapp.com

  # Optional: SMS (Twilio)
  SMS_DRIVER=twilio
  TWILIO_SID=your_account_sid
  TWILIO_AUTH_TOKEN=your_auth_token
  TWILIO_FROM=+1234567890

  # Optional: WhatsApp (Twilio)
  WHATSAPP_DRIVER=twilio
  WHATSAPP_FROM=whatsapp:+1234567890

  # Two-Factor
  TWO_FACTOR_ENABLED=false
  TWO_FACTOR_REQUIRED=false
  ```

- [ ] **3.2** Add helper function to `src/helpers.php`:
  ```php
  if (!function_exists('auth')) {
      function auth(?string $guard = null): mixed
      {
          $auth = app(\Packages\Authentication\Services\AuthManager::class);
          return $guard ? $auth->guard($guard) : $auth;
      }
  }
  ```

### Phase 4: Testing (15 minutes)

- [ ] **4.1** Test basic authentication:
  ```php
  // Create test file: test-auth.php
  require 'bootstrap/app.php';

  $auth = app(\Packages\Authentication\Services\AuthManager::class);

  // Test attempt
  $success = $auth->attempt([
      'email' => 'test@example.com',
      'password' => 'password'
  ]);

  var_dump($success); // Should be true
  var_dump($auth->user()); // Should show user array

  echo "✅ Authentication working!\n";
  ```

- [ ] **4.2** Test OTP service:
  ```php
  // test-otp.php
  require 'bootstrap/app.php';

  $otp = app(\Packages\Authentication\Services\OTPService::class);
  $db = app('database');

  $user = $db->table('users')->first();

  // Send OTP (will use email by default)
  $code = $otp->send($user, 'email');
  echo "OTP Code: {$code}\n";

  // Verify
  $valid = $otp->verify($user, $code);
  var_dump($valid); // Should be true

  echo "✅ OTP working!\n";
  ```

- [ ] **4.3** Test via HTTP requests:
  ```bash
  # Start server
  php nexus serve

  # Test login endpoint
  curl -X POST http://localhost:8000/login \
    -H "Content-Type: application/json" \
    -d '{"email":"test@example.com","password":"password"}'
  ```

### Phase 5: Optional Features (as needed)

- [ ] **5.1** SMS Setup (Twilio)
  - [ ] Create Twilio account at https://twilio.com
  - [ ] Get Account SID and Auth Token
  - [ ] Purchase phone number
  - [ ] Add credentials to `.env`

- [ ] **5.2** WhatsApp Setup (Twilio)
  - [ ] Enable WhatsApp on Twilio account
  - [ ] Get WhatsApp-enabled number
  - [ ] Add to `.env`

- [ ] **5.3** Create Views (Blade templates)
  - [ ] packages/Authentication/views/login.blade.php
  - [ ] packages/Authentication/views/register.blade.php
  - [ ] packages/Authentication/views/forgot-password.blade.php
  - [ ] packages/Authentication/views/reset-password.blade.php
  - [ ] packages/Authentication/views/verify-otp.blade.php

### Phase 6: Integration (10 minutes)

- [ ] **6.1** Protect your routes:
  ```php
  use Nexus\Http\Route\Get;

  #[Get('/dashboard', middleware: ['auth'])]
  public function dashboard()
  {
      $user = auth()->user();
      return view('dashboard', compact('user'));
  }
  ```

- [ ] **6.2** Add login/logout to your navigation:
  ```blade
  @if(auth()->check())
      <a href="/dashboard">Dashboard</a>
      <form action="/logout" method="POST">
          <button>Logout</button>
      </form>
  @else
      <a href="/login">Login</a>
      <a href="/register">Register</a>
  @endif
  ```

- [ ] **6.3** Use in controllers:
  ```php
  public function store(Request $request)
  {
      if (!auth()->check()) {
          return Response::json(['error' => 'Unauthorized'], 401);
      }

      $userId = auth()->id();
      $user = auth()->user();

      // Your logic...
  }
  ```

## Common Commands

```bash
# Check if package is loaded
php -r "require 'bootstrap/app.php'; var_dump(class_exists('Packages\Authentication\Package'));"

# Test authentication
php test-auth.php

# Test OTP
php test-otp.php

# Start development server
php nexus serve

# View routes
php nexus routes:list
```

## Verification Steps

Run these to verify everything is working:

```php
// 1. Check AuthManager is registered
$auth = app(\Packages\Authentication\Services\AuthManager::class);
dump($auth); // Should not be null

// 2. Check database tables exist
$db = app('database');
$tables = $db->query("SHOW TABLES")->fetchAll();
dump($tables); // Should include: users, password_resets, otp_verifications

// 3. Check helper function
dump(auth()); // Should return AuthManager instance

// 4. Check configuration loaded
dump(config('auth.default')); // Should return 'web'

// 5. Test full flow
$success = auth()->attempt(['email' => 'test@example.com', 'password' => 'password']);
dump($success); // Should be true
dump(auth()->check()); // Should be true
dump(auth()->user()); // Should show user data
```

## Troubleshooting

### Issue: Package not loading
```bash
# Check if Package.php exists
ls -la packages/Authentication/Package.php

# Check namespace
php -r "require 'packages/Authentication/Package.php'; echo 'Package loads';"
```

### Issue: Tables not created
```bash
# Check MySQL connection
mysql -u root -p your_database -e "SELECT 1;"

# Re-run migrations
mysql -u root -p your_database < packages/Authentication/database/migrations/create_users_table.sql
```

### Issue: OTP not sending
- Check email configuration
- Check Twilio credentials
- Check phone number format (+1234567890)
- Check logs for errors

### Issue: Authentication not persisting
- Check session middleware is registered
- Check session configuration in config/session.php
- Clear browser cookies

## Success Indicators

You'll know it's working when:

✅ No errors when starting the app
✅ `auth()` helper returns AuthManager
✅ Can login with test credentials
✅ `auth()->user()` returns user data
✅ Protected routes redirect to login
✅ OTP codes are sent and verified
✅ Password reset emails are sent

## Next Steps After Setup

1. **Create your first authenticated page**
2. **Implement user registration flow**
3. **Set up email verification**
4. **Add OTP to sensitive operations**
5. **Implement role-based access control**

## Time Estimate

- **Minimum setup** (file-based, no OTP): 30-45 minutes
- **Full setup** (with SMS/WhatsApp): 60-90 minutes
- **With custom views**: 2-3 hours

## Support

If you encounter issues:

1. Check `IMPLEMENTATION_GUIDE.md` for detailed code
2. Review `README.md` for usage examples
3. Check `COMPLETE_SUMMARY.md` for overview
4. Verify all steps in this checklist

## Final Check

Before considering it complete, verify:

- [ ] All files created from implementation guides
- [ ] All database migrations run successfully
- [ ] Configuration added to .env
- [ ] Helper function added to helpers.php
- [ ] Test user can login successfully
- [ ] OTP can be sent and verified
- [ ] Protected routes redirect properly
- [ ] Session persists across requests

**Congratulations! Your authentication system is ready!** 🎉
