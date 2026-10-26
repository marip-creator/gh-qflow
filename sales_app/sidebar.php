<div>
    <h4>
        Food Market
    </h4>
    <div><p class = "text text-start">Welcome, 
        <?php if($_SESSION['role']=='admin') echo "Administrator";
                if($_SESSION['role']=='owner') echo "Owner";
                if($_SESSION['role']=='customer') echo "Customer";
        ?> 
        <?php echo $_SESSION['f_name'];?>!
        </p>
    </div>

        <hr>
        <ul class = "nav nav-pills flex-column">

            <li class="nav-item mb-2">
                <a href="homepage.php" class = "nav-link text-dark">
                    🏠 Home
                </a>
            </li>

        <?php if($_SESSION['role'] == 'customer'){ ?>
            <li class="nav-item mb-2">
                <a href="cart_list.php" class = "nav-link text-dark">
                    🛒 Cart
                </a>
            </li>
        <?php } ?>


        <?php if($_SESSION['role'] == 'owner'){ ?>
            <li class="nav-item mb-2">
                <a href="product_entry.php" class = "nav-link text-dark">
                    ➕ Add a Product
                </a>
            </li>
        <?php } ?>

        <?php if($_SESSION['role'] == 'admin'){ ?>
            <li class="nav-item mb-2">
                <a href="manage_user.php" class = "nav-link text-dark">
                    👥 Manage Users
                </a>
            </li>
        <?php } ?>
            
        </ul>
        </hr>
        <div class = "d-grid">
            <a href="logout.php" class="btn btn-danger" onsubmit="return confirm('Are you sure you want to logout?'); ">
                Logout
            </a>
        </div>
</div>
