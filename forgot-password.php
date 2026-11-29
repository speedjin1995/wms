<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8">
  <meta http-equiv="X-UA-Compatible" content="IE=edge">
  <title>Synctronix | Forgot Password</title>
  <meta name="viewport" content="width=device-width, initial-scale=1">

  <!-- Font Awesome -->
  <link rel="stylesheet" href="plugins/fontawesome-free/css/all.min.css">
  <!-- Theme style -->
  <link rel="stylesheet" href="dist/css/adminlte.min.css">

  <style>
      .brand-panel {
        position: relative;
        background: url(assets/login-background.jpg);
        background-repeat: no-repeat;
        background-size: cover;
        background-position: center right;
      }
      
      .brand-panel-overlay {
        position: absolute;
        inset: 0;
        background: rgba(0, 0, 0, 0.55);
      }

      .pw-wrap {
        position: relative;
      }

      .pw-wrap .form-control {
        padding-right: 44px;
      }

      .pw-toggle {
        position: absolute; right: 12px; top: 50%;
        transform: translateY(-50%);
        background: none; border: none;
        cursor: pointer; color: #6c757d;
        font-size: 1rem; padding: 0;
      }

      .pw-toggle:focus {
        outline: 2px solid #007bff;
        border-radius: 4px;
      }

      .form-footer {
        position: absolute;
        bottom: 1.5rem; left: 0;
        right: 0;
        text-align: center;
        font-size: 12px;
        line-height: 20px;
        letter-spacing: 0.75px;
        font-weight: 400;
        color: #2f333e !important;
      }

      .form-control {
        padding: 5px 10px;
        border: 1px solid #243958;
        border-radius: 5px;
        font-size: 15px;
        line-height: 23px;
        letter-spacing: 0.75px;
        font-weight: 400;
        color: #2f333e;
        box-shadow: unset;
      }

      .form-control:focus {
        color: #2f333e;
        border-color: #3fb84e !important;
        box-shadow: unset;
      }

      .custom-sign-btn {
        background: #3fb84e;
        color: #fff;
        padding: 10px 25px;
        font-size: 16px;
        line-height: 24px;
        letter-spacing: 0.75px;
        font-weight: 700;
        border: unset;
        border-radius: 5px;
        box-shadow: unset;
        width: 100%;
      }

      .custom-sign-btn:hover {
        background: #243958;
      }

      .custom-forgot-link {
        margin-top: 20px;
        display: flex;
        justify-content: center;
      }

      .custom-forgot-link .small {
        font-size: 15px;
        line-height: 23px;
        letter-spacing: 0.75px;
        font-weight: 400;
        color: #243958;
      }

      .custom-forgot-link .small:hover {
        color: #3fb84e;
      }
    </style>
</head>

  <body class="hold-transition">
    <div class="d-flex" style="min-height: 100vh; height: 100vh;">
    <!-- Left: Brand Panel (desktop only) -->
    <div class="brand-panel d-none d-lg-flex col-lg-6 p-0 flex-column align-items-center justify-content-center">
      <div class="brand-panel-overlay"></div>
      <div class="position-relative text-center text-white px-5">
        <img src="assets/mun-meng-white-logo.png" alt="Mun Meng Logo" class="d-block mx-auto mb-4" style="max-height: 30vh; width: auto;">
        <p style="font-size: 20px; line-height: 25px; letter-spacing: 0.75px; font-weight: 700; margin-bottom: 0px;">Enterprise-grade weighing operations,<br>built for speed, accuracy, and compliance.</p>
      </div>
    </div>

      <!-- Right: Form Panel -->
      <div class="col-lg-6 col-12 d-flex align-items-center justify-content-center px-4 px-md-5 position-relative" style="min-height: 100vh;">
        <div class="w-100" style="max-width:440px;">
          <p style="font-size: 12px; line-height: 20px; letter-spacing: 0.75px; font-weight: 700; text-transform: uppercase; color: #3fb84e; margin-bottom: 5px;">Account Recovery</p>
          <h2 style="font-size: 35px; line-height: 40px; letter-spacing: 0.75px; font-weight: 700; color: #243958; margin-bottom: 5px;">Forgot Password</h2>
          <p style="font-size: 16px; line-height: 24px; letter-spacing: 0.75px; font-weight: 400; color: #2f333e; margin-bottom: 25px;">Enter your registered email address and we'll send you a reset link.</p>
          <!-- PHP Error Alert -->
          <?php if (isset($_GET['error'])): ?>
            <div class="alert alert-danger" role="alert" aria-live="polite">
              <?php
                  $errors = [
                    'not_found' => 'No account found with that email address.',
                    'mail_fail' => 'Failed to send reset email. Please try again.' . (!empty($_GET['detail']) ? '<br><small>' . htmlspecialchars(urldecode($_GET['detail'])) . '</small>' : ''),
                    'invalid'   => 'Invalid reset link. Please request a new one.',
                    'expired'   => 'Your reset link has expired. Please request a new one.',
                  ];
                  echo $errors[$_GET['error']] ?? 'An error occurred.';
                ?>
            </div>
          <?php endif; ?>

          <!-- PHP Success Alert -->
          <?php if (isset($_GET['sent'])): ?>
            <div class="alert alert-success" role="alert" aria-live="polite">
              Reset link sent! Please check your email.
            </div>
          <?php endif; ?>

          <form action="php/resetPassword.php" method="post">
            <div class="form-group" style="margin-bottom: 20px;">
              <label for="userEmail" style="font-size: 16px; line-height: 24px; letter-spacing: 0.75px; font-weight: 700; color: #243958;">Email Address</label>
              <input type="email" class="form-control form-control-lg" id="userEmail" name="userEmail" placeholder="Enter your email address" autocomplete="email" autofocus required>
            </div>

            <button type="submit" class="btn btn-primary custom-sign-btn">Send Reset Link</button>
          </form>

          <div class="custom-forgot-link">
            <a href="login.html" class="small"><i class="fas fa-arrow-left mr-1"></i>Back to Login</a>
          </div>

          <p class="form-footer mb-0">&copy; Synctronix. All Rights Reserved.<span class="d-block">v1.0 &middot; Production</span></p>
        </div>
      </div>
    </div>

    <!-- jQuery -->
    <script src="plugins/jquery/jquery.min.js"></script>
    <!-- Bootstrap 4 -->
    <script src="plugins/bootstrap/js/bootstrap.bundle.min.js"></script>
    <!-- AdminLTE App -->
    <script src="dist/js/adminlte.min.js"></script>
  </body>
</html>
