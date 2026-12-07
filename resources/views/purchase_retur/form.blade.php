@extends('layouts.master')

@section('title', 'Retur Pembelian')

@section('content')
<!--Content right-->
<div class="col-sm-9 col-xs-12 content pt-3 pl-0">
    <h5 class="mb-0"><strong>Retur Pembelian</strong></h5>
    <span class="text-secondary">Transaksi <i class="fa fa-angle-right"></i> Retur Pembelian <i class="fa fa-angle-right"></i> Tambah</span>

    <div class="row mt-3">
        <div class="col-sm-12">
            <!--Datatable-->
            <div class="mt-1 mb-3 p-3 button-container bg-white border shadow-sm">
                <div class="container">
                    <form action="{{ route('purchase_retur.store') }}" method="POST">
                        @csrf
                        <div class="container">
                            <div class="row mb-2">
                                <!-- ID Beli and Tanggal Retur form controls sejajar -->
                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label for="purchase-id-input" class="col-form-label">ID Beli:</label>
                                        </div>
                                        <div class="col-12">
                                            <select class="form-control" id="purchase-id-input" name="purchase_id" required>
                                                <option value="">Pilih/Cari ID Beli</option>
                                                @foreach ($purchases as $purchase)
                                                    <option value="{{ $purchase->id }}" data-purchase-id="{{ $purchase->id }}">
                                                        {{ $purchase->purchase_id }} | {{ $purchase->tgl_beli }} - {{ $purchase->supplier->nama_perusahaan }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label for="tgl_retur" class="col-form-label">Tanggal Retur:</label>
                                        </div>
                                        <div class="col-12">
                                            <input type="date" name="tgl_retur" class="form-control tgl_retur" id="tgl_retur" required>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Nama Supplier, Nama Perusahaan and Keterangan form controls sejajar -->
                            <div class="row mt-2">
                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label for="nama_supplier" class="col-form-label">Nama Supplier:</label>
                                        </div>
                                        <div class="col-12">
                                            <select name="nama_supplier" id="nama_supplier" class="form-control" required>
                                                <option value="" disabled selected>Pilih Supplier</option>
                                                @foreach ($suppliers as $supplier)
                                                    <option value="{{ $supplier->id }}">{{ $supplier->nama_supplier }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label for="nama_perusahaan" class="col-form-label">Nama Perusahaan:</label>
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="nama_perusahaan" id="nama_perusahaan" class="form-control" readonly>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row mt-2 mb-4">
                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label for="keterangan" class="col-form-label">Keterangan:</label>
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="keterangan" class="form-control keterangan" placeholder="Ex: Retur pembelian Indomie karena expired">
                                        </div>
                                    </div>
                                </div>
                                <!-- Display Total Harga -->
                                <div class="col-12 col-md-6">
                                    <div class="row">
                                        <div class="col-12">
                                            <label for="total" class="col-form-label">Total:</label>
                                        </div>
                                        <div class="col-12">
                                            <input type="text" name="total" id="total" class="form-control total" value="0" readonly>
                                        </div>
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
                                                <th class="text-center">Total</th>
                                                <th class="text-center">Expired</th>
                                                <th class="text-center">Aksi</th> 
                                            </tr>
                                        </thead>
                                        <tbody id="cart-products"></tbody>
                                    </table>
                                </div>
                            </div>

                            <!-- Hidden inputs for cart products -->
                            <div id="cart-products-hidden"></div>

                            <!-- Action buttons -->
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <a href="{{ route('purchase_retur.index') }}" class="btn btn-danger btn-block">
                                        Cancel
                                    </a>
                                </div>
                                <div class="col-12 col-md-6">
                                    <button type="button" class="btn btn-primary btn-block" data-toggle="modal" data-target="#confirmModal">
                                        Submit
                                    </button>                                    
                                </div>
                            </div>
                        </div>

                        <div id="cart-products-hidden"></div>
                    </form>
                </div>
            </div>
            <!--/Datatable-->  
        </div>
    </div>

    <!-- Modal Konfirmasi -->
    <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalLabel">Konfirmasi Penyimpanan Data</h5>
                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <h5>Apakah Anda yakin?</h5>
                    <p>Data yang disimpan tidak dapat diubah.</p>
                    </div>
                    <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">Batal</button>
                    <button type="button" class="btn btn-primary" id="confirmSubmit">Ya, Simpan</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.getElementById('purchase-id-input').addEventListener('change', function() {
            var selectedPurchaseId = this.value;

            if (selectedPurchaseId) {
                // Lakukan permintaan AJAX untuk mendapatkan data supplier dan produk berdasarkan purchase_id
                fetch(`{{ url('get-purchase-details') }}/${selectedPurchaseId}`)
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            // Ambil data supplier
                            var supplier = data.supplier;

                            // Pilih ID supplier yang sesuai pada dropdown
                            var supplierSelect = document.getElementById('nama_supplier');
                            supplierSelect.value = supplier.id; // Pilih option yang sesuai

                            // Isi nama perusahaan
                            document.getElementById('nama_perusahaan').value = supplier.nama_perusahaan;

                            // Tampilkan daftar produk yang dibeli di tabel
                            displayProductsInCart(data.products);
                        } else {
                            alert('Data pembelian tidak ditemukan!');
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                    });
            }
        });

        function displayProductsInCart(products) {
            // Kosongkan tabel produk terlebih dahulu
            document.getElementById('cart-products').innerHTML = '';
            var totalHarga = 0; // Menyimpan total harga yang dihitung
            
            // Kosongkan elemen hidden sebelumnya
            document.getElementById('cart-products-hidden').innerHTML = '';

            products.forEach(product => {
                var row = document.createElement('tr');
                row.setAttribute('data-product-id', product.id);
                
                var totalProduk = product.quantity * product.base_price; // Hitung total harga produk
                
                row.innerHTML = `
                    <td class="text-left">${product.nama_produk}</td>
                    <td class="text-center">
                        <!-- Editable quantity input field -->
                        <input type="number" class="form-control quantity-input" required value="${product.quantity}" min="1" data-product-id="${product.id}">
                    </td>
                    <td class="text-center">${product.base_price}</td>
                    <td class="text-center total-harga">${totalProduk}</td>
                    <td class="text-center">${product.tgl_expired}</td>
                    <td class="text-center">
                        <button type="button" class="btn btn-danger btn-sm" onclick="removeProduct(this)">Remove</button>
                    </td>
                `;
                
                document.getElementById('cart-products').appendChild(row);
                
                totalHarga += totalProduk; // Tambahkan total produk ke totalHarga

                // Tambahkan data produk ke hidden form
                var hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.name = 'products[]'; // Menyimpan array produk
                hiddenInput.value = JSON.stringify({
                    product_id: product.id,
                    kode: product.kode,
                    detail_product_id: product.detail_product_id,
                    quantity: product.quantity,
                    base_price: product.base_price,
                    tgl_expired: product.tgl_expired,
                });

                document.getElementById('cart-products-hidden').appendChild(hiddenInput);
            });

            // Tampilkan total harga di sebelah kanan keterangan
            document.getElementById('total').value = totalHarga;
        }

        // Event listener for quantity changes
        document.getElementById('cart-products').addEventListener('input', function(event) {
            if (event.target.classList.contains('quantity-input')) {
                var productId = event.target.getAttribute('data-product-id');
                var updatedQuantity = event.target.value;

                // Cari harga satuan untuk produk ini
                var row = event.target.closest('tr');
                var price = parseFloat(row.querySelector('td:nth-child(3)').textContent);
                var totalCell = row.querySelector('.total-harga');
                
                // Hitung total harga berdasarkan quantity yang diperbarui
                var updatedTotal = updatedQuantity * price;
                totalCell.textContent = updatedTotal;

                // Update total harga di sebelah kanan keterangan
                updateTotal();

                // Update data tersembunyi untuk produk yang diperbarui
                updateHiddenProductData(productId, updatedQuantity, price, updatedTotal);
            }
        });

        // Fungsi untuk memperbarui data tersembunyi
        function updateHiddenProductData(productId, quantity, price, total) {
            // Cari elemen input tersembunyi yang sesuai dengan produk
            var hiddenInputs = document.querySelectorAll('#cart-products-hidden input[name="products[]"]');
            
            hiddenInputs.forEach(function(input) {
                var productData = JSON.parse(input.value);
                
                if (productData.product_id == productId) {
                    // Update quantity dan total pada data produk yang ada di input tersembunyi
                    productData.quantity = quantity;
                    productData.base_total = total; // Total yang baru dihitung

                    // Memperbarui nilai input tersembunyi dengan data yang sudah diperbarui
                    input.value = JSON.stringify(productData);
                }
            });
        }


        // Fungsi untuk menghitung total harga
        function updateTotal() {
            var total = 0;
            document.querySelectorAll('.total-harga').forEach(function(cell) {
                total += parseFloat(cell.textContent);
            });
            document.getElementById('total').value = total;
        }

        // Function to remove a product from the cart
        function removeProduct(button) {
            var row = button.closest('tr');
            var productId = row.getAttribute('data-product-id');
            
            // Remove the product row from the table
            row.remove();

            // Remove the corresponding hidden input for the removed product
            removeHiddenProductData(productId);

            // Update total price after removal
            updateTotal();
        }

        // Function to remove hidden product data when a product is removed
        function removeHiddenProductData(productId) {
            // Find the hidden input associated with the removed product and remove it
            var hiddenInputs = document.querySelectorAll('#cart-products-hidden input[name="products[]"]');
            
            hiddenInputs.forEach(function(input) {
                var productData = JSON.parse(input.value);
                
                if (productData.product_id == productId) {
                    input.remove(); // Remove the corresponding hidden input
                }
            });
        }

        // Function to update the total price
        function updateTotal() {
            var total = 0;
            document.querySelectorAll('.total-harga').forEach(function(cell) {
                total += parseFloat(cell.textContent);
            });
            document.getElementById('total').value = total;
        }

        // Event listener for quantity changes
        document.getElementById('cart-products').addEventListener('input', function(event) {
            if (event.target.classList.contains('quantity-input')) {
                var productId = event.target.getAttribute('data-product-id');
                var updatedQuantity = event.target.value;

                // Find price and update total
                var row = event.target.closest('tr');
                var price = parseFloat(row.querySelector('td:nth-child(3)').textContent);
                var totalCell = row.querySelector('.total-harga');
                
                var updatedTotal = updatedQuantity * price;
                totalCell.textContent = updatedTotal;

                // Update hidden data for the product
                updateHiddenProductData(productId, updatedQuantity, price, updatedTotal);

                // Update the total price
                updateTotal();
            }
        });

        // Function to update the hidden product data when quantity changes
        function updateHiddenProductData(productId, quantity, price, total) {
            var hiddenInputs = document.querySelectorAll('#cart-products-hidden input[name="products[]"]');
            
            hiddenInputs.forEach(function(input) {
                var productData = JSON.parse(input.value);
                
                if (productData.product_id == productId) {
                    productData.quantity = quantity;
                    productData.base_total = total;
                    input.value = JSON.stringify(productData); // Update the hidden input with new data
                }
            });
        }

        // Function to handle the form submission and ensure only remaining products are saved
        document.querySelector('form').addEventListener('submit', function(e) {
            // Only include products in the hidden input array that are currently visible in the cart
            var hiddenInputs = document.querySelectorAll('#cart-products-hidden input[name="products[]"]');
            var visibleProducts = [];

            hiddenInputs.forEach(function(input) {
                var productData = JSON.parse(input.value);
                // Add visible products to the array
                if (document.querySelector(`tr[data-product-id="${productData.product_id}"]`)) {
                    visibleProducts.push(input.value);
                }
            });

            // Update the hidden inputs with the filtered products (only visible products)
            document.getElementById('cart-products-hidden').innerHTML = '';
            visibleProducts.forEach(function(productData) {
                var input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'products[]';
                input.value = productData;
                document.getElementById('cart-products-hidden').appendChild(input);
            });
        });
    
    </script>
    <script>
        // Script untuk mengatur nilai tanggal otomatis ke hari ini
        document.addEventListener('DOMContentLoaded', function() {
            // Ambil elemen input tanggal
            var tglBeliInput = document.getElementById('tgl_retur');
            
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

        document.getElementById('confirmSubmit').addEventListener('click', function() {
            // Submit the form after confirmation
            document.querySelector('form').submit();
            
            // Close the modal
            $('#confirmModal').modal('hide');
        });

    </script>
@endsection
