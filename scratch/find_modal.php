<?php
$h = file_get_contents(__DIR__ . '/extracted_cart_modal.html');
$posEmpty = strpos($h, 'data-cart-modal-empty');
if ($posEmpty !== false) {
    echo substr($h, $posEmpty - 50, 1000);
} else {
    echo "empty state not found";
}
