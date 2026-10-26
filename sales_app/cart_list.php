<?php 
    session_start();
    if(!isset($_SESSION['logged-in'])) {
        echo "<script>
            alert('You must log in first to use this site!');
            window.location.href = 'index.php';
            </script>";
    }
?>
<?php
    include('dbcon.php');
    include('header.php');
?>
<body class = "container">
    <!-- <h1 class = "text text-center text-primary text-success">CART LIST</h1> -->
     <div class = "container mt-4">
        <div class = "container-fluid">
            <div class = "row">

                <div class="col-lg-2 col-md-3">
                    <?php include('sidebar.php'); ?>
                </div>

                <div class="col-lg-10 col-md-9 p-4 mt-5">
                    <div class = "container-fluid">
                    <table class = "table table-hover table-striped table-bordered">
                        <thead>
                            <tr>
                                <th>PRODUCT ID</th>
                                <th>PRODUCT NAME</th>
                                <th>PRICE</th>
                                <th>QUANTITY</th>
                                <th>STOCK</th>
                                <th>SALES</th>
                                <th>IMAGE</th>
                                <th>UPDATE</th>
                                <th>DELETE</th>
                                <th>BUY</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                                $current_id = $_SESSION['id'];
                                
                                $query = "SELECT
                                            a.ID,
                                            a.F_name,
                                            a.L_name,
                                            b.cart_id,
                                            b.cdate,
                                            b.id,
                                            c.c_id,
                                            c.cart_id,
                                            c.prod_id,
                                            c.cqty,
                                            d.prod_id,
                                            d.prod_name,
                                            d.price,
                                            d.quantity,
                                            d.image,
                                            (c.cqty * d.price) AS subtotal

                                            FROM customer_table AS a

                                            INNER JOIN cart_master AS b
                                                ON a.id = b.id
                                            
                                            INNER JOIN cart_detail AS c
                                                ON b.cart_id = c.cart_id
                                            
                                            INNER JOIN product_table AS d
                                                ON c.prod_id = d.prod_id

                                            WHERE a.id = '$current_id'
                                        ";
                                $result = mysqli_query($connection,$query);

                                while($row = mysqli_fetch_assoc($result)){
                            ?>
                            <tr>
                                <td><?php echo $row['prod_id']; ?></td>
                                <td><?php echo $row['prod_name']; ?></td>
                                <td>₱<?php echo $row['price']; ?></td>
                                <td>
                                        <input type="number" 
                                                id = "cqty_<?php echo $row['c_id']; ?>"
                                                name="cqty" 
                                                value="<?php echo $row['cqty']; ?>" 
                                                min="1" 
                                                max="<?php echo $row['quantity']; ?>" 
                                                step="1"
                                                oninput = "this.value = this.value.split('.')[0].replace(/[^0-9]/g,'')"
                                            style="width:70px;" 
                                            class="form-control form-control-sm">
                                        
                                </td>
                                <td><?php echo $row['quantity']; ?></td>
                                <td>₱<?php echo $row['subtotal']; ?></td>
                                <th><img src="images/<?php echo $row['image']; ?>" class = "product-image card-img-top" style = "width:70px; height:60px; object-fit:container";></th>
                                <th>
                                    <form action="update_cart.php" method="POST" onsubmit="syncQty(<?php echo $row['c_id']; ?>)" style="display:flex; gap:5px;">
                                        <input type="hidden" name="c_id" value="<?php echo $row['c_id']; ?>">
                                        <input type="hidden" name="cart_id" value="<?php echo $row['cart_id']; ?>">
                                        <input type="hidden" name="prod_id" value="<?php echo $row['prod_id']; ?>">
                                        <input type="hidden" name="cqty" id="hidden_cqty_<?php echo $row['c_id']; ?>" value="">
                                        <input type="submit" name="update_btn" value="UPDATE" class="btn btn-success">
                                    </form>
                                </th>  
                                <th>
                                    <a href="delete_cart.php?c_id=<?php echo $row['c_id']; ?>&cart_id=<?php echo $row['cart_id']; ?>" 
                                        class="btn btn-danger" 
                                        onclick="return confirm('Are you sure you wish to delete <?php echo $row['prod_name']; ?> from your cart?')">
                                        DELETE
                                    </a>
                                </th>
                                <th>
                                    <a href="checkout_cart.php?c_id=<?php echo $row['c_id']; ?>&cart_id=<?php echo $row['cart_id']; ?>&prod_id=<?php echo $row['prod_id']; ?>&cqty=<?php echo $row['cqty']; ?>"
                                        class = "btn btn-primary" 
                                        onclick="return confirm('Are you sure you want to buy <?php echo $row['prod_name']; ?>?');">
                                        CHECKOUT
                                    </a>   
                                </th>
                            </tr>
                            <?php
                                }
                            ?>
                        </tbody>
                    </table>
                    <button class = "btn btn-success" onclick="goToHomepage()">Add Product to Cart</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
        
    
    <script>
        function syncQty(c_id){
            var qtyInput = document.getElementById('cqty_' + c_id);
            document.getElementById('hidden_cqty_' + c_id).value = qtyInput.value;
        }

        function goToHomepage(){ // -- outdated function, but still works
            window.location.href = "set_status.php"
        }
    </script>
</body>
</html>