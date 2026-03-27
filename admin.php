<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Admin Login</title>
  <!-- Import Bootstrap -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    body {
      font-family: 'Mitr', sans-serif;
      background: linear-gradient(to right, #6a11cb, #2575fc);
      display: flex;
      justify-content: center;
      align-items: center;
      height: 100vh;
      margin: 0;
    }

    .login-container {
      max-width: 400px;
      padding: 30px;
      border-radius: 15px;
      background-color: white;
      box-shadow: 0 10px 20px rgba(0, 0, 0, 0.1);
      transition: all 0.3s ease;
    }

    .login-container:hover {
      box-shadow: 0 15px 30px rgba(0, 0, 0, 0.15);
      transform: translateY(-5px);
    }

    .form-control {
      margin-bottom: 20px;
      border-radius: 10px;
      box-shadow: inset 0 1px 3px rgba(0, 0, 0, 0.12);
      transition: all 0.3s ease;
    }

    .form-control:focus {
      box-shadow: 0 0 5px rgba(0, 123, 255, 0.8);
      border-color: #2575fc;
    }

    .btn-primary {
      border-radius: 10px;
      padding: 12px 20px;
      font-size: 16px;
      transition: all 0.3s ease;
    }

    .btn-primary:hover {
      background-color: #1a5bb8;
      border-color: #1a5bb8;
    }

    h2 {
      font-weight: bold;
      color: #2575fc;
    }
  </style>
</head>

<body>
  <div class="login-container">
    <h2 class="text-center mb-4">Admin Login</h2>
    <form action="login.php" method="POST">
      <div class="mb-3">
        <label for="username" class="form-label">Username</label>
        <input type="text" class="form-control" id="username" name="username" required>
      </div>
      <div class="mb-3">
        <label for="password" class="form-label">Password</label>
        <input type="password" class="form-control" id="password" name="password" required>
      </div>
      <button type="submit" class="btn btn-primary w-100">Login</button>
    </form>
  </div>

  <!-- Import Bootstrap JS -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>
