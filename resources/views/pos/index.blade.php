@extends('layouts.master')

@section('title', 'Penjualan')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0" ><strong>Penjualan</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Penjualan</span>
    
    <div class="row mt-3">
        <div class="col-sm-12">
            <!--Datatable-->
            <div class="mt-1 mb-3 p-3 button-container bg-white border shadow-sm">
                <div class="container">
                    <form action="{{ route('transactions.store') }}" method="POST">
                        @csrf
                        <div class="container">

                            <div class="row mb-2">
                                <div class="col">
                                    <div class="d-flex" id="barcode-form">
                                        <input type="text" class="form-control" id="barcode-input" placeholder="Scan barcode / ketik kode produk (otomatis dicari, atau tekan Enter)" autocomplete="off">
                                    </div>
                                </div>
                            </div>
                        
                            <div class="user-cart">
                                <div class="card">
                                    <table class="table table-hover table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Nama Produk</th>
                                                <th class="text-center">Quantity</th>
                                                <th class="text-center">Harga Satuan</th>
                                                <th class="text-center">Aksi</th> 
                                            </tr>
                                        </thead>
                                        <tbody id="cart-products"></tbody>
                                    </table>
                                </div>
                            </div>
                            
                            <!-- Customer and payment details -->
                            <div class="row mt-2">
                                <div class="col">Nama:</div>
                                <div class="col text-right">
                                    <input type="text" name="nama_customer" value="Pelanggan Umum" class="form-control nama_customer" required>
                                </div>
                            </div>
                    
                            <div class="row mt-2">
                                <div class="col">Metode Bayar:</div>
                                <div class="col text-right">
                                    <select name="metode_bayar" class="form-control metode_bayar">
                                        <option value="Tunai">Tunai</option>
                                        <option value="QRIS">QRIS</option>
                                        <option value="Transfer">Transfer</option>
                                    </select>
                                </div>
                            </div>
                    
                            <div class="row mt-2">
                                <div class="col">Total:</div>
                                <div class="col text-right">
                                    <input type="text" id="total_display" value="0" readonly class="form-control total text-right">
                                    <input type="hidden" name="total" id="total" value="0">
                                </div>
                            </div>
                    
                            <div class="row mt-2">
                                <div class="col">Diterima:</div>
                                <div class="col text-right">
                                    <div class="input-group">
                                        <input type="text" inputmode="numeric" id="accept_display" class="form-control received text-right" placeholder="0" autocomplete="off" oninput="onAcceptInput(this)" required>
                                        <input type="hidden" name="accept" id="accept" value="0">
                                        <button type="button" class="btn btn-secondary" title="Hitung Pembayaran" onclick="fillAcceptedWithTotal()">
                                            <i class="fas fa-refresh"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                                                      
                            <div class="row my-2">
                                <div class="col">Kembali:</div>
                                <div class="col text-right"> 
                                    <input type="text" id="return_display" value="0" readonly class="form-control return text-right">
                                    <input type="hidden" name="return" id="return" value="0">
                                </div>
                            </div>
                    
                            <!-- Hidden inputs for cart products -->
                            <div id="cart-products-hidden"></div> <!-- Tempatkan ini di sini -->
                    
                            <!-- Action buttons -->
                            <div class="row">
                                <div class="col">
                                    <button type="button" class="btn btn-danger btn-block" id="cancel-cart">Cancel</button>
                                </div>
                                <div class="col">
                                    <button type="submit" class="btn btn-primary btn-block">Submit</button>
                                </div>
                            </div>
                        </div>
                    </form>                   
                    
                    
                </div>
                                            
                
            </div>
            <!--/Datatable-->

        </div>
    </div>

    <script>
        // Event listener untuk tombol cancel-cart
        document.getElementById('cancel-cart') && document.getElementById('cancel-cart').addEventListener('click', function() {
            // Refresh halaman saat tombol diklik
            location.reload();
        });
    </script>
    
    <script>
        // Listen for the barcode input
        // Pencarian produk dari kode/barcode:
        // - otomatis setelah berhenti mengetik/scan 0,5 detik (scanner tanpa Enter tetap terbaca)
        // - langsung saat Enter / Tab (scanner yang mengirim Enter)
        // Pesan "tidak ditemukan" hanya muncul saat Enter, supaya tidak muncul ketika kode belum lengkap.
        var barcodeTimer = null;
        var barcodeInput = document.getElementById('barcode-input');

        if (barcodeInput) barcodeInput.addEventListener('input', function() {
            clearTimeout(barcodeTimer);
            var barcode = this.value.trim();
            if (barcode.length > 0) {
                barcodeTimer = setTimeout(function() { fetchProductByBarcode(barcode, false); }, 500);
            }
        });

        if (barcodeInput) barcodeInput.addEventListener('keydown', function(e) {
            if (e.key !== 'Enter' && e.key !== 'Tab') return;
            var barcode = this.value.trim();
            if (e.key === 'Enter' || barcode.length > 0) e.preventDefault(); // jangan submit form transaksi
            clearTimeout(barcodeTimer);
            if (barcode.length > 0) {
                fetchProductByBarcode(barcode, true);
            }
        });
    
        // Function to fetch product by barcode
        function fetchProductByBarcode(barcode, showNotFound) {
            fetch('{{ url('fetch-product-by-barcode') }}/' + encodeURIComponent(barcode))
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        // Add product to cart or update quantity if already exists
                        addToCart(data.product);
                        // Clear the barcode input field after adding to the cart
                        if (document.getElementById('barcode-input').value.trim() === barcode) document.getElementById('barcode-input').value = '';
                    } else {
                        if (showNotFound) {
                            alert('Produk dengan kode "' + barcode + '" tidak ditemukan.');
                            document.getElementById('barcode-input').select();
                        }
                    }
                })
                .catch(error => {
                    console.error('Error:', error);
                });
        }
    
        // Function to update the cart table
        function addToCart(product) {
            var existingRow = document.querySelector(`#cart-products tr[data-product-id="${product.id}"]`);
            
            if (existingRow) {
                // If product already exists, update the quantity
                var quantityInput = existingRow.querySelector('.quantity');
                var newQuantity = parseInt(quantityInput.value) + 1;
                quantityInput.value = newQuantity;
                updateCart(); // Recalculate the total after changing quantity
            } else {
                // Create a new row for the product
                var row = document.createElement('tr');
                row.setAttribute('data-product-id', product.id);  // Set custom attribute to identify product row
    
                row.innerHTML = `
                    <td class="text-center">${product.nama_produk}</td>
                    <td class="text-center">
                        <div class="quantity-container d-flex align-items-center">
                            <button type="button" class="btn btn-sm btn-danger" onclick="updateQuantity(${product.id}, -1)">
                                <i class="fas fa-minus"></i>
                            </button>
                            <input type="number" name="products[${product.id}][quantity]" value="1" min="1" class="form-control quantity" onchange="updateCart()">
                            <button type="button" class="btn btn-sm btn-success" onclick="updateQuantity(${product.id}, 1)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </td>

                    <td class="text-center" data-price="${product.harga_produk}">${formatRibuan(product.harga_produk)}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeProduct(this)">Remove</button>
                    </td>
                `;
    
                document.getElementById('cart-products').appendChild(row);
    
                // Add hidden input for the product ID
                var hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'products[' + product.id + '][id]';
                hiddenInput.value = product.id;
                document.getElementById('cart-products-hidden').appendChild(hiddenInput);
    
                // Update total calculation
                updateCart();
            }
        }
    
        function formatRibuan(angka) {
            var num = Math.round(parseFloat(angka) || 0);
            var isNegative = num < 0;
            var str = Math.abs(num).toString().replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            return (isNegative ? '-' : '') + str;
        }

        function onAcceptInput(input) {
            var digits = input.value.replace(/[^0-9]/g, '');
            var numeric = digits === '' ? 0 : parseInt(digits, 10);
            document.getElementById('accept').value = numeric;
            input.value = digits === '' ? '' : formatRibuan(numeric);
            calculateReturn();
        }

        // Function to update the cart total price and the cart
        function updateCart() {
            var total = 0;
    
            // Iterate over all rows to calculate the total price
            var rows = document.querySelectorAll('#cart-products tr');
            rows.forEach(row => {
                var quantity = parseFloat(row.querySelector('.quantity').value) || 0;
                var priceCell = row.querySelectorAll('td')[2];
                var price = parseFloat(priceCell.getAttribute('data-price')) || 0;
                total += price * quantity;
            });
    
            // Update total input
            document.getElementById('total').value = total;
            document.getElementById('total_display').value = formatRibuan(total);
    
            // Recalculate the return amount
            calculateReturn();
        }
    
        function calculateReturn() {
            var total = parseFloat(document.getElementById('total').value) || 0;
            var accepted = parseFloat(document.getElementById('accept').value) || 0;
            var returnAmount = accepted - total;
            
            document.getElementById('return').value = returnAmount;
            document.getElementById('return_display').value = formatRibuan(returnAmount);
        }

    
        // Function to update the quantity
        function updateQuantity(productId, change) {
            var row = document.querySelector(`#cart-products tr[data-product-id="${productId}"]`);
            var quantityInput = row.querySelector('.quantity');
            var newQuantity = parseInt(quantityInput.value) + change;
    
            if (newQuantity >= 1) {
                quantityInput.value = newQuantity;
                updateCart();
            }
        }
    
        // Function to remove a product from the cart
        function removeProduct(button) {
            var row = button.closest('tr');
            row.remove();
    
            // Update the total after removing the product
            updateCart();
        }

        function fillAcceptedWithTotal() {
            var total = parseFloat(document.getElementById('total').value) || 0;
            document.getElementById('accept').value = total;
            document.getElementById('accept_display').value = formatRibuan(total);
            
            // Memanggil kembali perhitungan kembali
            calculateReturn();
        }

    </script>
    
    
@endsection