<?php 
    session_set_cookie_params(0);
    session_start();
    include('dbcon.php');
?>
<?php include('header.php');?>
<body class = "d-flex justify-content-center align-items-center vh-100">
    <div class = "card p-4" style = "width:350px;">
        <form class = "container" action="index.php" method = "POST">
            <h4 class = "text text-center text-primary">User Login</h4>
            <table>
                <tr>
                    <td>USERNAME</td>
                    <td><input type="text" name = "username" placeholder = "USERNAME"></td>
                </tr>
                <tr>
                    <td>PASSWORD</td>
                    <td><input type="password" name = "password" placeholder = "PASSWORD"></td>
                </tr>
            </table>
            <div class = "text-center mt-3">
                <input type="submit" class = "btn btn-primary" name = "login-btn" value = "LOGIN">
            </div>
            <label>Not Registered Yet?</label>
            <a href="registration.php">Click HERE!</a>
        </form>
    </div>
    <?php 
        if(isset($_POST['login-btn'])){
            $username = $_POST['username'];
            $password = $_POST['password'];

            $query = "SELECT * FROM customer_table WHERE username = '$username' AND password = '$password'";
            $result = mysqli_query($connection, $query);

            if(mysqli_num_rows($result)>0){
                $row=mysqli_fetch_assoc($result);

                if($row['status'] == 'approved'){
                    $_SESSION['id'] = $row['ID'];
                    $_SESSION['f_name'] = $row['F_name'];
                    $_SESSION['l_name'] = $row['L_name'];
                    $_SESSION['role'] = $row['role'];
                    $_SESSION['logged-in'] = true;

                    header("location:homepage.php");
                    exit();
                } else {
                    echo "<script>
                    alert('Your account is not approved yet!');
                    window.location.href = 'index.php';
                    </script>";
                    exit();
                }
            } else {
                echo "<script>
                    alert('Invalid username or password!');
                    window.location.href = 'index.php';
                    </script>";
                    exit();
            }
        }
    ?>
</body>
</html>