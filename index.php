<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
	<title>DSWD FO XI - ECT Payroll System</title>
	<meta http-equiv="Content-Type" content="text/html;charset=UTF-8">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<link rel="icon" type="image/png" href="images/icons/dswd_icon.jpg"/>
	<!-- Poppins. Falls back to sans-serif if offline. -->
	<link rel="preconnect" href="https://fonts.googleapis.com">
	<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
	<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
	<script src="js/javascript1.js"></script>
	<script src="js/javascript2.js"></script>
	<style>
		:root {
			--font-sans: 'Poppins', sans-serif;

			--page-bg: #f1f5f9;
			--card-bg: #ffffff;
			--ink: #111827;
			--label: #1f2937;
			--field-bg: #e8effc;
			--field-border: #c9d6ee;
			--placeholder: #8b97b1;
			--primary: #2e2e8f;
			--primary-hover: #25257a;
			--radius-card: 32px;
			--radius-field: 8px;
			--focus: #5b5bd6;
		}

		* { box-sizing: border-box; }

		html, body { height: 100%; margin: 0; }

		body {
			font-family: var(--font-sans);
			line-height: 1.5;
			-webkit-font-smoothing: antialiased;
			background: var(--page-bg);
			color: var(--ink);
			display: flex;
			align-items: center;
			justify-content: center;
			padding: 24px;
		}

		.login-card {
			width: 100%;
			max-width: 1000px;
			min-height: 450px;
			background: var(--card-bg);
			border-radius: var(--radius-card);
			box-shadow: 0 25px 60px rgba(15, 23, 42, 0.14);
			display: grid;
			grid-template-columns: 1fr 1fr;
			gap: 0;
			padding: 16px;
		}

		/* ---------- Left: form ---------- */
		.login-left {
			display: flex;
			flex-direction: column;
			justify-content: center;
			padding: 24px 56px;
		}

		.login-logo {
			display: flex;
			justify-content: center;
			margin-bottom: 28px;
		}
		.login-logo img {
			max-width: 100%;
			height: 64px;
			object-fit: contain;
		}

		.login-title {
			margin: 0 0 8px;
			text-align: center;
			font-size: 20px;
			font-weight: 600;
		}
		.login-subtitle {
			margin: 0 0 32px;
			text-align: center;
			font-size: 14px;
		}

		.field { margin-bottom: 22px; }
		.field label {
			display: block;
			margin-bottom: 8px;
			font-size: 14px;
			font-weight: 500;
			color: var(--label);
		}
		.field-control { position: relative; }
		.field input[type="text"],
		.field input[type="password"] {
			width: 100%;
			height: 38px;
			padding: 0 14px;
			font: inherit;
			font-size: 14px;
			color: var(--ink);
			background: var(--field-bg);
			border: 1px solid var(--field-border);
			border-radius: var(--radius-field);
			outline: none;
			transition: border-color .15s, box-shadow .15s;
		}
		.field input::placeholder {
			color: var(--placeholder);
			opacity: 1;
		}
		.field input:focus {
			border-color: var(--focus);
			box-shadow: 0 0 0 3px rgba(91, 91, 214, 0.2);
		}
		.field input[type="password"],
		.field input.has-toggle { padding-right: 42px; }

		.toggle-pass {
			position: absolute;
			top: 0;
			right: 0;
			height: 100%;
			width: 40px;
			display: flex;
			align-items: center;
			justify-content: center;
			background: none;
			border: 0;
			color: #7c8aa5;
			cursor: pointer;
		}
		.toggle-pass:hover { color: var(--primary); }
		.toggle-pass:focus-visible { outline: 2px solid var(--focus); border-radius: 6px; }
		.toggle-pass svg { width: 18px; height: 18px; }

		.btn-login {
			width: 100%;
			height: 38px;
			margin-top: 8px;
			font: inherit;
			font-size: 14px;
			font-weight: 600;
			color: #fff;
			background: var(--primary);
			border: 0;
			border-radius: var(--radius-field);
			cursor: pointer;
			transition: background .15s;
		}
		.btn-login:hover { background: var(--primary-hover); }
		.btn-login:focus-visible { outline: 2px solid var(--focus); outline-offset: 2px; }

		/* ---------- Right: image panel (no color overlay) ---------- */
		.login-right {
			position: relative;
			border-radius: 22px;
			overflow: hidden;
			background: url('images/login-bg.png') center / cover no-repeat;
			display: flex;
			flex-direction: column;
			align-items: center;
			justify-content: center;
			gap: 20px;
		}
		.pill {
			position: relative;
			padding: 14px 26px;
			font-size: 18px;
			font-weight: 600;
			color: #fff;
			background: rgba(255, 255, 255, 0.18);
			border-radius: 999px;
			backdrop-filter: blur(4px);
			-webkit-backdrop-filter: blur(4px);
		}

		/* ---------- Responsive ---------- */
		@media (max-width: 880px) {
			.login-card { grid-template-columns: 1fr; padding: 8px; }
			.login-right { display: none; }
			.login-left { padding: 32px 24px; }
		}
	</style>
</head>
<body>

	<main class="login-card">
		<section class="login-left">
			<form method="post" action="index.php" autocomplete="off">

				<div class="login-logo">
					<img src="images/icons/logo-dswd.png" alt="DSWD Field Office 11 - Davao Region">
				</div>

				<h1 class="login-title">Welcome</h1>
				<p class="login-subtitle">Please login to your account to continue</p>

				<div class="field">
					<label for="empid"></label>
					<div class="field-control">
						<input type="text" name="empid" id="empid" placeholder="Employee ID" autocomplete="username">
					</div>
				</div>

				<div class="field">
					<label for="pass"></label>
					<div class="field-control">
						<input type="password" name="pass" id="pass" placeholder="Password" autocomplete="current-password">
						<button type="button" class="toggle-pass" id="togglePass" aria-label="Show password">
							<svg id="eyeIcon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
								<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
								<circle cx="12" cy="12" r="3"/>
							</svg>
						</button>
					</div>
				</div>

				<button class="btn-login" type="submit" name="login">Login</button>


				<!-- kept from the original page (hidden) -->
				<a name="add_data" hidden onclick="myFunction()" id="add_data">Forgot Password?</a>
			</form>
		</section>

		<aside class="login-right" aria-hidden="true"></aside>
	</main>

	<script>
		(function () {
			var pass = document.getElementById('pass');
			var toggle = document.getElementById('togglePass');
			var icon = document.getElementById('eyeIcon');

			var eyeOpen = '<path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>';
			var eyeOff = '<path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/>';

			toggle.addEventListener('click', function () {
				var show = pass.type === 'password';
				pass.type = show ? 'text' : 'password';
				icon.innerHTML = show ? eyeOff : eyeOpen;
				toggle.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
			});
		})();
	</script>

</body>
</html>

<?php  
error_reporting(0);
date_default_timezone_set('Asia/Manila');
$date_today = date("Y-m-d H:i:s");
$date_today1 = date("Y-m-d");
include("dbconnect.php"); 

if (isset($_POST['login'])){ 		
	$empid = trim($_POST['empid']);
	$pass  = trim($_POST['pass']);

	if ($empid === '' && $pass === '') {
		echo "<script>alert('Employee ID and Password are required!');</script>";
	} elseif ($empid === '') {
		echo "<script>alert('Employee ID is required!');</script>";
	} elseif ($pass === '') {
		echo "<script>alert('Password is required!');</script>";
	} else {

		$user_pass = utf8_encode($pass);

		$sql1 = "SELECT * from lib_users where empid ='$empid' and emppassword = '$user_pass'";
		$result1 = mysqli_query($conn,$sql1);
		
		if($row1=  mysqli_fetch_assoc($result1)){ 	
			$user_type = $row1['user_type'];
			
			// Generate a token
			$token = bin2hex(random_bytes(32));

			// Save the generated token to the lib_users table
			$sql_update_token = "UPDATE lib_users SET token = '$token' WHERE empid = '$empid' ";
			$execute = mysqli_query($conn, $sql_update_token);
			
			$_SESSION['token'] = $token; // token session
			$_SESSION['userid']		= $empid;
			$_SESSION['user_type']	= $user_type;
			$action = 'Login ' . $empid;
			if($user_type=='Validator'){
				echo "<script>window.open('validation.php?userid=$empid','_self')</script>";
			}elseif($user_type=='Team Leader'){
				echo "<script>window.open('dashboard.php?userid=$empid','_self')</script>";
			}elseif($user_type=='Tagger'){
				echo "<script>window.open('tagger.php?userid=$empid','_self')</script>";
			}elseif($user_type=='Payroll'){
				echo "<script>window.open('payroll_list.php?userid=$empid','_self')</script>";
			}elseif($user_type=='GO'){
				echo "<script>window.open('validation.php?userid=$empid','_self')</script>";
			}else{				
				echo "<script>alert('Invalid Usertype!')</script>";
				}
			$sql1 = "SELECT MAX(id) as ctr_audit FROM tbl_audit_log";
				$result1 = $conn->query($sql1);
				$row1 = $result1->fetch_assoc();
				$ctr_audit = $row1['ctr_audit'];

				// Increment the audit log ID if audit_no is not empty
				if ($audit_no <> '' || $audit_no <> null) {
					$ctr_audit = $audit_no;
				} else {
					$ctr_audit = $ctr_audit + 1;
					// Save the audit log
					
				}

			$save_to_dtr1 = "INSERT INTO tbl_audit_log (description, updated_by, date_updated, audit_no) VALUES ('$action', '$empid', '$date_today', '$ctr_audit')";
			$rundtr1 = mysqli_query($conn, $save_to_dtr1);				
			}
		else{
			echo "<script>alert('Invalid Credentials!');</script>";
		}
	}
}
?>