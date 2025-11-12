<!DOCTYPE html>
<html lang="en">
<head>
		<meta charset="UTF-8">
		<meta name="viewport" content="width=device-width, initial-scale=1.0">
		<title>Dashboard - PHP Blog</title>
		<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
		<!-- Custom admin styles -->
		<link rel="stylesheet" href="assets/css/admin.css">
		<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.0/font/bootstrap-icons.css">
</head>
<body class="bg-light">
<nav class="navbar navbar-dark bg-dark">
	<div class="container-fluid">
		<button class="mobile-menu-toggle d-md-none" type="button" onclick="document.querySelector('.sidebar').classList.toggle('show'); document.querySelector('.sidebar-overlay').classList.toggle('show');">
			<i class="bi bi-list"></i>
		</button>
		<a class="navbar-brand" href="index.php">
			<i class="bi bi-speedometer2"></i> Admin Dashboard
		</a>
		<div class="d-flex align-items-center text-white">
			<span class="me-3">
				<i class="bi bi-person-circle"></i> Admin User
			</span>
			<a href="../auth/logout.php" class="btn btn-sm" style="background: rgba(255,255,255,0.1); color: white; border: 1px solid rgba(255,255,255,0.2); transition: all 0.2s">
				<i class="bi bi-box-arrow-right"></i> Logout
			</a>
		</div>
	</div>
</nav>
<div class="container-fluid">
	<!-- overlay used on small screens when sidebar is open -->
	<div class="sidebar-overlay" onclick="document.querySelector('.sidebar').classList.remove('show'); document.querySelector('.sidebar-overlay').classList.remove('show');"></div>
	<div class="row">
