<?php 
    session_start();
    if(!isset($_SESSION['logged-in'])) {
        echo "<script>
            alert('You must log in first!!!');
            window.location.href = 'index.php';
            </script>";
        exit();
    }
    
    include('dbcon.php');

    if(isset($_GET['c_id']) && isset($_GET['cart_id']) && isset($_GET['prod_id']) && isset($_GET['cqty'])){
        $c_id = $_GET['c_id'];
        $cart_id = $_GET['cart_id'];
        $prod_id = $_GET['prod_id'];
        $cqty = $_GET['cqty'];
        $id = $_SESSION['id'];

        // STEP 1: Check if the product is in stock
        $query_stock = "SELECT quantity FROM product WHERE prod_id = '$prod_id'";
        $result_stock = mysqli_query($connection, $query_stock);
        $row_stock = mysqli_fetch_assoc($result_stock);

        if($row_stock && $row_stock['quantity'] >= $cqty){
            // STEP 2: Update the product stock
            $new_quantity = $row_stock['quantity'] - $cqty;
            $query_update_stock = "UPDATE product SET quantity = '$new_quantity' WHERE prod_id = '$prod_id'";
            mysqli_query($connection, $query_update_stock);

            // STEP 3: Remove the item from the cart
            $query_delete_cart_item = "DELETE FROM cart_detail WHERE c_id = '$c_id'";
            mysqli_query($connection, $query_delete_cart_item);

            echo "<script>
                    alert('Purchase successful!');
                    window.location.href = 'cart_list.php';
                </script>";
            exit();
        } else {
            echo "<script>
                    alert('Not enough stock available!');
                    window.location.href = 'cart_list.php';
                </script>";
            exit();
        }
    } else {
        echo "<script>
                alert('Invalid request!');
                window.location.href = 'cart_list.php';
                </script>";
        exit();
    }
    
?>