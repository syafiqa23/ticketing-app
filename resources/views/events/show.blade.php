<x-layouts.app>
    <section class="max-w-7xl mx-auto py-12 px-6">
        <nav class="mb-6">
            <div class="breadcrumbs">
                <ul>
                    <li><a href="{{ route('home') }}" class="link link-neutral">Beranda</a></li>
                    <li><a href="#" class="link link-neutral">Event</a></li>
                    <li>{{ $event->judul }}</li>
                </ul>
            </div>
        </nav>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
            <!-- Left / Main area -->
            <div class="lg:col-span-2">
                <div class="card bg-base-100 shadow">
                    <figure>
                        <img src="{{ $event->gambar
      ? asset('storage/' . $event->gambar)
      : 'https://img.daisyui.com/images/stock/photo-1606107557195-0e29a4b5b4aa.webp'
  }}" alt="{{ $event->judul }}" class="w-full h-96 object-cover" />
                    </figure>
                    <div class="card-body">
                        <div class="flex justify-between items-start gap-4">
                            <div>
                                <h1 class="text-3xl font-extrabold">{{ $event->judul }}</h1>
                                <p class="text-sm text-gray-500 mt-1">
                                    {{ \Carbon\Carbon::parse($event->tanggal_waktu)->locale('id')->translatedFormat('d F Y, H:i') }} • 📍
                                    {{ $event->lokasi }}
                                </p>

                                <div class="mt-3 flex gap-2 items-center">
                                    <span class="badge badge-primary">{{ $event->kategori?->nama ?? 'Tanpa Kategori' }}</span>
                                    <span class="badge">{{ $event->user?->name ?? 'Penyelenggara' }}</span>
                                </div>
                            </div>

                        </div>

                        <p class="mt-4 text-gray-700 leading-relaxed">{{ $event->deskripsi }}</p>

                        <div class="divider"></div>

                        <h3 class="text-xl font-bold">Pilih Tiket</h3>

                        <div class="mt-4 space-y-4">
                            @forelse($event->tikets as $tiket)
                            <div class="card card-side shadow-sm p-4 items-center">
                                <div class="flex-1">
                                    <h4 class="font-bold">{{ $tiket->tipe }}</h4>
                                    <p class="text-sm text-gray-500">Stok: <span id="stock-{{ $tiket->id }}">{{ $tiket->stok }}</span></p>
                                    <p class="text-sm mt-2">{{ $tiket->keterangan ?? '' }}</p>
                                </div>

                                <div class="w-44 text-right">
                                    <div class="text-lg font-bold">
                                        {{ $tiket->harga ? 'Rp ' . number_format($tiket->harga, 0, ',', '.') : 'Gratis' }}
                                    </div>

                                    <div class="mt-3 flex items-center justify-end gap-2">
                                        <button type="button" class="btn btn-sm btn-outline" data-action="dec" data-id="{{ $tiket->id }}"
                                            aria-label="Kurangi satu">−</button>
                                        <input id="qty-{{ $tiket->id }}" type="number" min="0" max="{{ $tiket->stok }}" value="0"
                                            class="input input-bordered w-16 text-center" data-id="{{ $tiket->id }}" />
                                        <button type="button" class="btn btn-sm btn-outline" data-action="inc" data-id="{{ $tiket->id }}"
                                            aria-label="Tambah satu">+</button>
                                    </div>

                                    <div class="text-sm text-gray-500 mt-2">Subtotal: <span id="subtotal-{{ $tiket->id }}">Rp 0</span>
                                    </div>
                                </div>
                            </div>
                            @empty
                            <div class="alert alert-info">Tiket belum tersedia untuk acara ini.</div>
                            @endforelse
                        </div>

                    </div>
                </div>
            </div>

            <!-- Right / Summary -->
            <aside class="lg:col-span-1">
                <div class="card sticky top-24 p-4 bg-base-100 shadow">
                    <h4 class="font-bold text-lg">Ringkasan Pembelian</h4>

                    <div class="mt-4">
                        <div class="flex justify-between text-sm text-gray-500"><span>Item</span><span id="summaryItems">0</span>
                        </div>
                        <div class="flex justify-between text-xl font-bold mt-1"><span>Total</span><span id="summaryTotal">Rp
                                0</span></div>
                    </div>

                    <div class="divider"></div>

                    <div id="selectedList" class="space-y-2 text-sm text-gray-700">
                        <p class="text-gray-500">Belum ada tiket dipilih</p>
                    </div>

                    @auth
                    <button id="checkoutButton" class="btn btn-primary !bg-blue-900 text-white btn-block mt-6" onclick="openCheckout()" disabled>Checkout</button>
                    @else
                    <a href="{{ route('login') }}" class="btn btn-primary btn-block mt-6 text-white">Login untuk Checkout</a>
                    @endauth

                </div>
            </aside>
        </div>

        <!-- Checkout Modal -->
        <dialog id="checkout_modal" class="modal">
            <form method="dialog" class="modal-box">
                <h3 class="font-bold text-lg">Konfirmasi Pembelian</h3>
                <div class="mt-4 space-y-2 text-sm">
                    <div id="modalItems">
                        <p class="text-gray-500">Belum ada item.</p>
                    </div>

                    <div class="divider"></div>
                    <div class="flex justify-between items-center">
                        <span class="font-bold">Total</span>
                        <span class="font-bold text-lg" id="modalTotal">Rp 0</span>
                    </div>
                </div>

                <div class="modal-action">
                    <button class="btn">Tutup</button>
                    <button type="button" class="btn btn-primary px-4 !bg-blue-900 text-white" id="confirmCheckout">Konfirmasi</button>
                </div>
            </form>
        </dialog>

    </section>

    <script>
        (() => {
            const tickets = {
                @foreach ($event->tikets as $tiket)
                {{ $tiket->id }}: {
                    id: {{ $tiket->id }},
                    price: {{ $tiket->harga ?? 0 }},
                    stock: {{ $tiket->stok }},
                    tipe: @js($tiket->tipe)
                },
                @endforeach
            };

            const formatRupiah = value => 'Rp ' + Number(value).toLocaleString('id-ID');
            const checkoutButton = document.getElementById('checkoutButton');

            function updateTicketSubtotal(id) {
                const ticket = tickets[id];
                const quantity = Number(document.getElementById(`qty-${id}`).value || 0);
                document.getElementById(`subtotal-${id}`).textContent = formatRupiah(quantity * ticket.price);
            }

            function updateSummary() {
                let itemCount = 0;
                let total = 0;
                const selectedItems = [];

                Object.values(tickets).forEach(ticket => {
                    const quantity = Number(document.getElementById(`qty-${ticket.id}`).value || 0);
                    if (quantity < 1) return;

                    itemCount += quantity;
                    total += quantity * ticket.price;
                    selectedItems.push(
                        `<div class="flex justify-between"><span>${ticket.tipe} x ${quantity}</span><span>${formatRupiah(quantity * ticket.price)}</span></div>`
                    );
                });

                document.getElementById('summaryItems').textContent = itemCount;
                document.getElementById('summaryTotal').textContent = formatRupiah(total);
                document.getElementById('selectedList').innerHTML = selectedItems.join('') ||
                    '<p class="text-gray-500">Belum ada tiket dipilih</p>';

                if (checkoutButton) checkoutButton.disabled = itemCount === 0;
            }

            document.querySelectorAll('[data-action="inc"], [data-action="dec"]').forEach(button => {
                button.addEventListener('click', () => {
                    const ticket = tickets[button.dataset.id];
                    const input = document.getElementById(`qty-${ticket.id}`);
                    const current = Number(input.value || 0);
                    input.value = button.dataset.action === 'inc'
                        ? Math.min(current + 1, ticket.stock)
                        : Math.max(current - 1, 0);
                    updateTicketSubtotal(ticket.id);
                    updateSummary();
                });
            });

            document.querySelectorAll('input[id^="qty-"]').forEach(input => {
                input.addEventListener('change', () => {
                    const ticket = tickets[input.dataset.id];
                    input.value = Math.min(Math.max(Number(input.value || 0), 0), ticket.stock);
                    updateTicketSubtotal(ticket.id);
                    updateSummary();
                });
            });

            window.openCheckout = () => {
                const items = Object.values(tickets).filter(ticket =>
                    Number(document.getElementById(`qty-${ticket.id}`).value || 0) > 0
                );
                document.getElementById('modalItems').innerHTML = items.map(ticket => {
                    const quantity = Number(document.getElementById(`qty-${ticket.id}`).value);
                    return `<div class="flex justify-between"><span>${ticket.tipe} x ${quantity}</span><span>${formatRupiah(quantity * ticket.price)}</span></div>`;
                }).join('');
                document.getElementById('modalTotal').textContent = document.getElementById('summaryTotal').textContent;
                document.getElementById('checkout_modal').showModal();
            };

            document.getElementById('confirmCheckout').addEventListener('click', async event => {
                const button = event.currentTarget;
                const items = Object.values(tickets).map(ticket => ({
                    tiket_id: ticket.id,
                    jumlah: Number(document.getElementById(`qty-${ticket.id}`).value || 0),
                })).filter(item => item.jumlah > 0);

                if (items.length === 0) {
                    alert('Pilih minimal satu tiket.');
                    return;
                }

                button.disabled = true;
                button.textContent = 'Memproses...';

                try {
                    const response = await fetch(@js(route('orders.store')), {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                        },
                        body: JSON.stringify({ event_id: {{ $event->id }}, items }),
                    });
                    const data = await response.json();

                    if (!response.ok) throw new Error(data.message || 'Pesanan gagal diproses.');

                    window.location.href = data.redirect || @js(route('orders.index'));
                } catch (error) {
                    alert(error.message);
                    button.disabled = false;
                    button.textContent = 'Konfirmasi';
                }
            });

            updateSummary();
        })();
    </script>
</x-layouts.app>
