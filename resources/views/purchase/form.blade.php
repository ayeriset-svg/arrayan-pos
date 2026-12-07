@extends('layouts.master')

@section('title', 'Pembelian')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0" ><strong>Pembelian</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Pembelian <i class="fa fa-angle-right"></i> Tambah</span>
    
    <div class="row mt-3">
        <div class="col-sm-12">
            <!--Datatable-->
            <div class="mt-1 mb-3 p-3 button-container bg-white border shadow-sm">
                <div class="container">
                    <form action="{{ route('purchase.store') }}" method="POST">
                        @csrf
                        <div class="container">

                            <div class="row mt-2">
                                <div class="col">Nama Supplier:</div>
                                <div class="col text-right">
                                    <select name="nama_supplier" class="form-control" id="nama_supplier" required>
                                        <option value="">Masukkan Supplier</option>
                                        @foreach ($suppliers as $supplier)
                                            <option value="{{ $supplier->id }}" data-nama-perusahaan="{{ $supplier->nama_perusahaan }}">
                                                {{ $supplier->nama_supplier }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>

                            <div class="row mt-2">
                                <div class="col">Nama Perusahaan:</div>
                                <div class="col text-right">
                                    <input type="text" name="nama_perusahaan" id="nama_perusahaan" class="form-control" required readonly>
                                </div>
                            </div>

                            <div class="row mt-2">
                                <div class="col">Tanggal Beli:</div>
                                <div class="col text-right">
                                    <input type="date" name="tgl_beli" class="form-control tgl_beli" id="tgl_beli" required>
                                </div>
                            </div>                            

                            <div class="row mt-2">
                                <div class="col">Keterangan:</div>
                                <div class="col text-right">
                                    <input type="text" name="keterangan" class="form-control keterangan" placeholder="Ex: Pembelian beras,minyak,dll">
                                </div>
                            </div>
                    
                            <div class="row mt-2">
                                <div class="col">Metode Bayar:</div>
                                <div class="col text-right">
                                    <select name="metode_bayar" class="form-control metode_bayar">
                                        <option value="Tunai">Tunai</option>
                                        <option value="Transfer">Transfer</option>
                                    </select>
                                </div>
                            </div>
                    
                            <div class="row mt-2">
                                <div class="col">Total:</div>
                                <div class="col text-right">
                                    <input type="number" name="total" id="total" value="0" readonly class="form-control total text-right">
                                </div>
                            </div>

                            <div class="row mb-2">
                                <div class="col">
                                    <div class="d-flex" id="barcode-form">
                                        <input type="text" class="form-control" id="barcode-input" placeholder="Scan barcode / ketik kode produk (otomatis dicari, atau tekan Enter)" autocomplete="off">
                                    </div>
                                </div>
                            </div>
                        
                            <div class="user-cart">
                                <div class="card">
                                    <table class="table table-bordered table-striped">
                                        <thead>
                                            <tr>
                                                <th class="text-center">Nama Produk</th>
                                                <th class="text-center">Quantity</th>
                                                <th class="text-center">Harga Satuan</th>
                                                <th class="text-center">Expired</th>
                                                <th class="text-center">Aksi</th> 
                                            </tr>
                                        </thead>
                                        <tbody id="cart-products"></tbody>
                                    </table>
                                </div>
                            </div>
                            
                    
                            <!-- Hidden inputs for cart products -->
                            <div id="cart-products-hidden"></div> <!-- Tempatkan ini di sini -->
                    
                            <!-- Action buttons -->
                            <div class="row">
                                <div class="col">
                                    <a href="{{ route('purchase.index') }}" class="btn btn-danger btn-block">
                                        Cancel
                                    </a>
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
        // Mengisi nama_perusahaan secara otomatis ketika nama_supplier dipilih
        document.getElementById('nama_supplier').addEventListener('change', function() {
            var selectedOption = this.options[this.selectedIndex];
            var namaPerusahaan = selectedOption.getAttribute('data-nama-perusahaan');
    
            // Isi nama_perusahaan dengan nama perusahaan dari supplier yang dipilih
            document.getElementById('nama_perusahaan').value = namaPerusahaan;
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
                            <input type="number" name="products[${product.id}][quantity]" value="1" min="1" class="form-control quantity" required onchange="updateCart()">
                            <button type="button" class="btn btn-sm btn-success" onclick="updateQuantity(${product.id}, 1)">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </td>
                    <td class="text-center">
                        <input type="number" name="products[${product.id}][harga_satuan]" value="" min="0" class="form-control harga_satuan text-right" placeholder="Masukkan harga" onchange="updateCart()">
                    </td>
                    <td class="text-center">
                        <input type="date" name="products[${product.id}][tgl_expired]" class="form-control" required>
                    </td>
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

        // Function to update the cart total price and the cart
        function updateCart() {
            var total = 0;

            // Iterate over all rows to calculate the total price
            var rows = document.querySelectorAll('#cart-products tr');
            rows.forEach(row => {
                var quantity = parseInt(row.querySelector('.quantity').value);  // Get quantity
                var hargaSatuan = parseFloat(row.querySelector('.harga_satuan').value);  // Get harga satuan (price per unit)
                
                // Check if harga satuan is a valid number
                if (!isNaN(hargaSatuan) && hargaSatuan > 0 && !isNaN(quantity) && quantity > 0) {
                    // Calculate total price for this product
                    total += hargaSatuan * quantity;
                }
            });

            // Update total input field with the calculated total
            document.getElementById('total').value = Math.round(total);  // Optional: toFixed(2) ensures 2 decimal places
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

    </script>
    
    <script>
        // Script untuk mengatur nilai tanggal otomatis ke hari ini
        document.addEventListener('DOMContentLoaded', function() {
            // Ambil elemen input tanggal
            var tglBeliInput = document.getElementById('tgl_beli');
            
            // Mendapatkan tanggal hari ini dalam format YYYY-MM-DD
            var today = new Date();
            var dd = String(today.getDate()).padStart(2, '0');
            var mm = String(today.getMonth() + 1).padStart(2, '0'); // Bulan dimulai dari 0
            var yyyy = today.getFullYear();
            
            // Format tanggal ke YYYY-MM-DD
            today = yyyy + '-' + mm + '-' + dd;
            
            // Mengisi input dengan tanggal hari ini
            tglBeliInput.value = today;
        });
    </script>
    
@endsection