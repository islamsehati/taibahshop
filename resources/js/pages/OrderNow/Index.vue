<template>
  <div class="flex h-screen">

          <!-- Overlay TUTUP -->
      <div
        v-if="isStoreClosed"
        class="fixed inset-0 z-500 flex items-center justify-center bg-black/50 backdrop-blur-sm px-4"
      >
        <div class="bg-red-600/95 text-white text-center px-8 py-4 rounded-xl shadow-xl">
          <p class="text-3xl font-bold">TUTUP</p>
          <p class="text-sm mt-1 font-medium text-white/90">
            Toko sedang tutup. Silakan pilih store lain.
          </p>
        </div>
      </div>

    <Toaster position="top-right" richColors />
    <!-- Sidebar Cart -->
    <CartSidebarOrderNow
      :isclosed="isStoreClosed"
      :items="activeCartItems"
      @update:items="replaceCartItems"     
      v-model:open="cartOpen"
      @checkout="openCheckout"
      @remove-item="removeCartItem"
      @clear-store-cart="clearActiveStoreCart"
    />

    <div class="flex-1 relative">
      <div @click="() => { cartOpen = true; }" class="hidden sm:flex cursor-pointer absolute -translate-1/2 top-1/2 left-1/2 z-20 bg-blue-500 text-white px-2 py-1 rounded-lg shadow-lg hover:bg-blue-600 transition-colors duration-300">
        Buka CART
      </div>
    </div>

    <!-- Product list -->
    <div ref="scrollContainer" class="overflow-auto ms-auto w-full sm:w-[calc(100vw-20rem)] lg:w-[calc(100vw-24rem)] pb-7 bg-linear-to-b from-white via-emerald-50 to-emerald-100 dark:from-blue-950 dark:via-green-950 dark:to-green-900" @scroll="onScroll">
      <!-- Header -->
      <div class="bg-linear-to-br from-sky-300 via-blue-500 to-blue-600 dark:from-blue-900 dark:via-blue-800 dark:to-green-900 rounded-b-[2rem] px-4 pt-3 pb-12">
        <div class="flex items-start justify-between gap-2">
          <!-- Salam & Nama Customer -->
          <div class="min-w-0">
            <p class="text-sm text-black/60 dark:text-white/60 italic">Assalamu'alaikum</p>
            <h1 class="text-3xl font-bold text-black dark:text-white truncate">
              {{ customerName }}
            </h1>
          </div>

          <div class="flex items-center gap-1 shrink-0">
            <!-- Tombol Cart -->
            <button
              class="relative p-2 text-white hover:text-blue-100"
              @click="cartOpen = true"
              title="Keranjang"
            >
              <span
                v-if="totalItems > 0"
                class="bg-red-500 text-white text-xs px-1.5 py-0.5 rounded-full absolute top-0 right-0"
              >
                {{ totalItems }}
              </span>
              <ShoppingBasket class="size-6" />
            </button>

            <!-- Pilih Toko -->
            <button
              class="p-2 text-white hover:text-blue-100"
              @click="storeOpen = true"
              title="Pilih Toko"
            >
              <Store class="size-6" />
            </button>
          </div>
        </div>
      </div>

      <!-- Search Input -->
      <div class="sticky top-3 z-30 px-3 -mt-6">
        <div class="relative flex items-center gap-2 bg-white dark:bg-gray-800 rounded-xl shadow-md px-3 py-2.5">
          <Search class="size-5 text-gray-500 dark:text-gray-300 shrink-0" />

          <input
            v-model="searchInput"
            @input="debouncedSearch"
            type="text"
              :placeholder="currentStore
                // ? `Cari Produk di ${currentStore.name} ~ ${currentStore.partner.name}` // ini catatan penting, jangan hapus
                ? `Cari di ${currentStore.name}...`
                : 'Pilih store terlebih dahulu...'"
            class="flex-1 min-w-0 bg-transparent outline-none text-base text-gray-800 dark:text-gray-100 placeholder:text-gray-500 dark:placeholder:text-gray-400"
          />

          <!-- Tombol Reset (X) -->
          <button
            v-if="searchInput.length > 0"
            @click="resetSearch"
            class="text-gray-800 dark:text-gray-100 hover:bg-gray-300 bg-gray-100 dark:bg-gray-700 rounded-full size-5 text-[10pt] shrink-0"
            title="Reset pencarian"
          >
            ✕
          </button>

          <!-- Tombol Filter -->
          <button
            class="text-gray-500 dark:text-gray-300 hover:text-blue-500 shrink-0"
            @click="filterOpen = true"
            title="Filter produk"
          >
            <SlidersHorizontal class="size-5" />
          </button>
        </div>
      </div>

      <!-- Products (masonry: isi kolom kiri dulu, tinggi kartu fleksibel) -->
      <div
        v-if="products?.data?.length"
        class="columns-2 xs:columns-3 lg:columns-4 xl:columns-5 gap-4 px-4 pt-4"
      >
        <div
          v-for="p in products.data"
          :key="p.id"
          class="mb-4 break-inside-avoid"
        >
          <ProductTileOrderNow
            :product="p"
            :cart-items="cartItems"
            :disabled="isStoreClosed"
            @add="addToCart"
            @updateQty="updateCartQty"
            @remove="removeFromCart"
          />
        </div>
      </div>

      <!-- Produk kosong -->
      <div
        v-else
        class="flex flex-col items-center justify-center text-center px-6 py-16"
      >
        <div class="size-16 rounded-full bg-white dark:bg-gray-800 shadow-sm flex items-center justify-center">
          <SearchX class="size-8 text-gray-400" />
        </div>
        <h2 class="mt-4 text-base font-semibold text-gray-800 dark:text-gray-100">
          Produk tidak ditemukan
        </h2>
        <p class="mt-1 text-sm text-gray-500 dark:text-gray-400 max-w-xs">
          Coba kata kunci lain, atau reset pencarian dan filter untuk melihat semua produk.
        </p>
        <button
          type="button"
          @click="resetSearchAndFilters"
          class="mt-4 px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 active:scale-95 transition"
        >
          Reset Pencarian & Filter
        </button>
      </div>

      <!-- Pagination -->
      <div
        class="flex justify-center mt-4"
        v-if="products?.links?.length > 3"
      >
        <nav
          class="flex items-center gap-1 text-sm overflow-x-auto whitespace-nowrap px-2 pb-3"
        >
          <!-- First -->
          <Link
            v-if="products.links[1]?.url"
            :href="products.links[1].url"
            @click="scrollToTop"
            preserve-scroll
            preserve-state
            class="px-3 py-1 border rounded hover:bg-muted flex items-center justify-center"
            title="First page"
          >
            <ChevronsLeft class="w-4 h-4" />
          </Link>

          <!-- Numbered -->
          <template
            v-for="(link, i) in products.links.filter(l => /^\d+$/.test(l.label))"
            :key="i"
          >
            <Link
              :href="link.url ?? '#'"
              @click="scrollToTop"
              preserve-scroll
              preserve-state
              class="px-3 py-1 border rounded hover:bg-muted hover:text-foreground"
              :class="{
                'bg-primary text-primary-foreground font-bold': link.active,
                'opacity-50 pointer-events-none': !link.url,
              }"
            >
              {{ link.label }}
            </Link>
          </template>

          <!-- Last -->
          <Link
            v-if="products.links[products.links.length - 2]?.url"
            :href="products.links[products.links.length - 2].url"
            @click="scrollToTop"
            preserve-scroll
            preserve-state
            class="px-3 py-1 border rounded hover:bg-muted flex items-center justify-center"
            title="Last page"
          >
            <ChevronsRight class="w-4 h-4" />
          </Link>
        </nav>
      </div>



      <!-- Tombol Kembali ke Atas -->
      <div
        class="sticky bottom-10 xs:bottom-0 z-30 flex justify-start px-4 pointer-events-none transition-[bottom] duration-250"
        :class="cartToastVisible ? 'max-sm:bottom-[calc(4.5rem+env(safe-area-inset-bottom))]!' : ''"
      >
        <Transition name="scroll-top">
          <button
            v-if="showScrollTop"
            class="pointer-events-auto flex items-center justify-center size-12 rounded-full bg-blue-600 text-white shadow-lg hover:bg-blue-700 active:scale-95 transition-colors"
            @click="scrollToTopSmooth"
            title="Kembali ke atas"
          >
            <ArrowUp class="size-6" />
          </button>
        </Transition>
      </div>

    </div>

    <!-- Sidebar Filter -->
     <transition name="slide-filter">
      <div
        v-if="filterOpen"
        class="fixed inset-0 z-40 flex"
      >
        <!-- Overlay -->
        <div
          class="absolute inset-0 bg-transparent"
          @click="filterOpen = false"
        ></div>

        <!-- Panel Sidebar -->
        <div
          class="relative ml-auto bg-white dark:bg-black w-80 h-full shadow-lg transform transition-transform duration-500 ease-in-out flex flex-col"
          :class="filterOpen ? 'translate-x-0' : 'translate-x-full'"
        >
          <!-- Header tetap fix di atas -->
          <div class="p-4 border-b flex justify-between items-center flex-shrink-0 bg-white dark:bg-black z-10">
            <div class="flex justify-start items-center">
              <h2 class="text-lg font-semibold">Filter Produk</h2>

              <!-- Tombol Reset Filter -->
              <button
                v-if="selectedCategories.length > 0 || selectedBrands.length > 0"
                @click="
                  selectedCategories = [];
                  selectedBrands = [];
                  router.get(storeUrl(), {
                    search: searchInput,
                    per_page: perPage,
                    sort_by: sortBy,
                    sort_direction: sortDirection
                  }, { preserveScroll: true, preserveState: true, replace: true });
                "
                class="py-1 px-2 ms-2 text-xs text-center rounded-md bg-red-200 dark:bg-red-900 hover:bg-gray-200 dark:hover:bg-gray-700 text-gray-600 dark:text-gray-200 transition-colors duration-300"
              >
                Reset Filter
              </button>
            </div>
            <button
              @click="filterOpen = false"
              class="text-gray-500 hover:text-gray-700"
            >
              ✕
            </button>
          </div>

          <!-- Isi filter scrollable -->
          <div class="flex-1 overflow-y-auto p-4 text-gray-400 text-sm">

                        
          <!-- Jumlah Per Halaman -->
          <h3 class="text-md font-semibold text-gray-700 dark:text-gray-200 mb-2">
            Tampil per Halaman
          </h3>
          <div class="flex flex-wrap gap-2">
            <button
              v-for="n in [20, 50, 100, 500, 1000]"
              :key="n"
              @click="setPerPage(n)"
              class="px-2 py-1 rounded-md border text-xs font-medium transition-colors duration-300"
              :class="perPage === n
                ? 'text-background border-gray-500 bg-gray-800 dark:bg-gray-100'
                : 'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700 dark:hover:bg-gray-700'"
            >
              {{ n }}
            </button>
          </div>
            
            <!-- Filter Sort -->
            <h3 class="text-md font-semibold text-gray-700 dark:text-gray-200 mt-4 mb-2">
              Urutkan Berdasarkan
            </h3>

            <div class="flex flex-col gap-2">
              <select
                v-model="sortBy"
                @change="applyFilters"
                class="w-full border rounded-md p-1 text-sm text-gray-800 dark:bg-gray-800 dark:text-white"
              >
                <option value="random">Acak</option>
                <option value="name">Nama Produk</option>
                <option value="price">Harga</option>
                <option value="created_at">Tanggal Dibuat</option>
                <option value="updated_at">Tanggal Diubah</option>
              </select>

              <!-- ✅ Sembunyikan direction saat random -->
              <select
                v-if="sortBy !== 'random'"
                v-model="sortDirection"
                @change="applyFilters"
                class="w-full border rounded-md p-1 text-sm text-gray-800 dark:bg-gray-800 dark:text-white"
              >
                <option value="asc">Naik (A–Z / Murah–Mahal / Terlama)</option>
                <option value="desc">Turun (Z–A / Mahal–Murah / Terbaru)</option>
              </select>
            </div>  

            <!-- Filter Category -->
            <h3 class="text-md font-semibold text-gray-700 dark:text-gray-200 mt-4 mb-2">
              Kategori
            </h3>

            <div class="flex flex-wrap gap-2">
              <button
                v-for="cat in categories"
                :key="cat.id"
                @click="toggleCategory(cat.id)"
                class="px-2 py-1 rounded-full border text-xs font-medium transition-colors duration-300"
                :class="selectedCategories.includes(cat.id)
                  ? 'bg-blue-500 text-white border-blue-500'
                  : 'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700 dark:hover:bg-gray-700'"
              >
                {{ cat.name }}
              </button>
            </div>

            <!-- Filter Brand -->
            <h3 class="text-md font-semibold text-gray-700 dark:text-gray-200 mt-4 mb-2">
              Brand
            </h3>

            <div class="flex flex-wrap gap-2">
              <button
                v-for="brand in brands"
                :key="brand.id"
                @click="toggleBrand(brand.id)"
                class="px-2 py-1 rounded-full border text-xs font-medium transition-colors duration-300"
                :class="selectedBrands.includes(brand.id)
                  ? 'bg-green-500 text-white border-green-500'
                  : 'bg-gray-100 text-gray-700 border-gray-300 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:border-gray-700 dark:hover:bg-gray-700'"
              >
                {{ brand.name }}
              </button>
            </div>  

          </div>
        </div>
      </div>
    </transition>

    <!-- Toast keranjang (mobile) -->
    <Transition name="cart-toast">
      <button
        v-if="cartToastVisible"
        type="button"
        class="sm:hidden fixed left-4 right-4 bottom-[max(1rem,env(safe-area-inset-bottom))] z-40
               flex items-center justify-between gap-3 px-4 py-3 rounded-xl
               bg-gray-900 text-white shadow-2xl border border-white/10"
        @click="openCartFromToast"
      >
        <span class="flex items-center gap-3 text-left min-w-0">
          <span class="relative shrink-0">
            <ShoppingBasket class="size-6" />
            <span class="absolute -top-1.5 -right-2 bg-red-500 text-white text-[10px] font-bold min-w-[18px] h-[18px] px-1 rounded-full flex items-center justify-center">
              {{ totalItems }}
            </span>
          </span>
          <span class="flex flex-col min-w-0">
            <span class="text-xs text-white/70">{{ totalItems }} item di keranjang</span>
            <span class="text-sm font-semibold truncate">Rp{{ activeCartSubtotal.toLocaleString('id-ID') }}</span>
          </span>
        </span>
        <span class="shrink-0 text-sm font-semibold text-blue-300">
          Lihat Keranjang
        </span>
      </button>
    </Transition>

    <!-- Checkout Modal -->
    <CheckoutModalOrderNow
      v-model:open="checkoutOpen"
      v-model:items="activeCartItems"
      :activeStore="currentStore"
      :userName="userName"
      :ongkosKirim="props.ongkosKirim"
      @done="handleOrderDone"
    />

    <!-- Store Modal -->
    <StoreModal
      v-model:open="storeOpen"
      :stores="stores"
      :activeStore="currentStore"
      @select="applyStoreFilter"
    />
  </div>
</template>

<script setup>
import { ref, watch, computed, onMounted, onBeforeUnmount } from "vue";
import { router, Link, usePage } from "@inertiajs/vue3";
import ProductTileOrderNow from "@/Components/ProductTileOrderNow.vue";
import CartSidebarOrderNow from "@/Components/CartSidebarOrderNow.vue";
import CheckoutModalOrderNow from "@/Components/CheckoutModalOrderNow.vue";
import StoreModal from "@/Components/StoreModal.vue";
import { ShoppingBasket, ChevronsLeft, ChevronsRight, SlidersHorizontal, Store, Search, SearchX, ArrowUp } from "lucide-vue-next";
import { Toaster } from "vue-sonner";
import "vue-sonner/style.css";

/* =========================
   PROPS
========================= */
const props = defineProps({
  products: Object,
  validImages: { type: Array, default: () => [] },
  search: { type: String, default: "" },
  users: Array,
  userName: String,
  categories: Array,
  brands: Array,
  stores: Array,
  currentStore: Object,
  ongkosKirim: { type: Array, default: () => [] },
});

const isStoreClosed = computed(() => {
  return props.currentStore && props.currentStore.is_open === false;
});

const customerName = computed(() => props.userName || "Taibers");

/* =========================
   INITIAL STORE REDIRECT
========================= */
const storeFromLS = Number(localStorage.getItem("ordernow_selected_store"));
const urlParams = new URLSearchParams(window.location.search);
const isOnStoreSlugPage = window.location.pathname.startsWith('/@');

if (props.currentStore) {
  localStorage.setItem("ordernow_selected_store", props.currentStore.id);
  localStorage.setItem("ordernow_selected_store_slug", props.currentStore.slug);
}

if (storeFromLS && !isOnStoreSlugPage) {
  // Cari slug dari props.stores berdasarkan id
  const savedStore = props.stores?.find(s => s.id === storeFromLS);
  if (savedStore?.slug) {
    router.visit(`/@${savedStore.slug}`, {
      method: "get",
      replace: true,
      preserveState: false,
    });
  }
}

/* =========================
   STATE
========================= */
const page = ref( Number(new URLSearchParams(window.location.search).get("page")) || 1 );
const perPage = ref(Number(urlParams.get("per_page")) || 100);
const sortBy = ref("updated_at");
const sortDirection = ref("desc");
const searchInput = ref(props.search || "");

const selectedCategories = ref([]);
const selectedBrands = ref([]);
const selectedStore = ref(Number(urlParams.get("store")) || 1);

const storeOpen = ref(false);
const scrollContainer = ref(null);
const showScrollTop = ref(false);

function onScroll() {
  const el = scrollContainer.value;
  if (!el) return;
  showScrollTop.value = el.scrollTop > el.clientHeight / 2;
}

/* =========================
   SCROLL PERSIST
========================= */
onBeforeUnmount(() => {
  if (scrollContainer.value) {
    localStorage.setItem("ordernow_scroll", scrollContainer.value.scrollTop);
  }
});

onMounted(() => {
  const saved = localStorage.getItem("ordernow_scroll");
  if (scrollContainer.value && saved) {
    scrollContainer.value.scrollTop = Number(saved);
  }
  onScroll();
});

function scrollToTop() {
  requestAnimationFrame(() => {
    if (scrollContainer.value) {
      scrollContainer.value.scrollTop = 0;
    }
  });
}

function scrollToTopSmooth() {
  if (scrollContainer.value) {
    scrollContainer.value.scrollTo({ top: 0, behavior: "smooth" });
  }
}


/* =========================
   QUERY BUILDER (DITAMBAH PAGE)
========================= */
function buildQuery(overrides = {}) {
  return {
    search: searchInput.value ?? "",
    categories: selectedCategories.value.join(","),
    brands: selectedBrands.value.join(","),
    per_page: perPage.value ?? 100,
    sort_by: sortBy.value ?? "updated_at",
    sort_direction: sortDirection.value ?? "desc",
    page: overrides.page ?? page.value ?? 1,
    ...overrides,
  };
}

function storeUrl() {
  const slug = props.currentStore?.slug;
  return slug ? `/@${slug}` : '/ordernow';
}

/* =========================
   FILTER ACTIONS
========================= */
function setPerPage(n) {
  perPage.value = n;
  page.value = 1;

  router.get(storeUrl(), buildQuery(), {  // ← ganti /ordernow
    preserveScroll: true,
    preserveState: true,
    replace: true,
  });
}

function toggleCategory(id) {
  const idx = selectedCategories.value.indexOf(id);
  idx > -1
    ? selectedCategories.value.splice(idx, 1)
    : selectedCategories.value.push(id);

  page.value = 1;
  applyFilters();
}

function toggleBrand(id) {
  const idx = selectedBrands.value.indexOf(id);
  idx > -1
    ? selectedBrands.value.splice(idx, 1)
    : selectedBrands.value.push(id);

  page.value = 1;
  applyFilters();
}

function applyStoreFilter(store) {
  selectedStore.value = store.id;
  page.value = 1;

  // Navigasi ke URL dengan slug
  router.visit(`/@${store.slug}`, {
    method: 'get',
    data: buildQuery({ page: 1 }),
    preserveScroll: true,
    preserveState: false, // false karena ganti store = ganti halaman
    replace: true,
  });

  // localStorage tetap pakai branch_id
  localStorage.setItem("ordernow_selected_store", store.id);
  localStorage.setItem("ordernow_selected_store_slug", store.slug);
}

function applyFilters() {
  page.value = 1;

  router.get(storeUrl(), buildQuery({ page: 1 }), {  // ← ganti /ordernow
    preserveScroll: true,
    preserveState: true,
    replace: true,
  });
}


/* =========================
   INIT FROM URL
========================= */
onMounted(() => {
  const params = new URLSearchParams(window.location.search);

  if (params.get("page"))
    page.value = Number(params.get("page"));

  if (params.get("per_page"))
    perPage.value = Number(params.get("per_page"));

  if (params.get("search"))
    searchInput.value = params.get("search");

  if (params.get("categories"))
    selectedCategories.value = params.get("categories").split(",").map(Number);

  if (params.get("brands"))
    selectedBrands.value = params.get("brands").split(",").map(Number);

  if (params.get("sort_by"))
    sortBy.value = params.get("sort_by");

  if (params.get("sort_direction"))
    sortDirection.value = params.get("sort_direction");
});



/* =========================
   SEARCH (DEBOUNCE)
========================= */
let timeout = null;
const debouncedSearch = () => {
  clearTimeout(timeout);

  timeout = setTimeout(() => {
    page.value = 1;

    router.get(storeUrl(), buildQuery({ page: 1 }), {  // ← ganti /ordernow
      preserveScroll: true,
      preserveState: true,
      replace: true,
    });
  }, 500);
};


function resetSearch() {
  searchInput.value = "";
  page.value = 1;
  applyFilters();
}

function resetSearchAndFilters() {
  searchInput.value = "";
  selectedCategories.value = [];
  selectedBrands.value = [];
  page.value = 1;
  applyFilters();
}

/* =========================
   CART (UNCHANGED)
========================= */
const cartKey = "ordernow_cart_v1";
const cartItems = ref(JSON.parse(localStorage.getItem(cartKey) || "[]"));

// Hapus preview gambar lama yang filenya sudah tidak ada.
function sanitizeCartPreviews() {
  const valid = new Set(props.validImages || []);
  let changed = false;
  for (const item of cartItems.value) {
    if (item.preview && !valid.has(item.preview)) {
      item.preview = "";
      changed = true;
    }
  }
  if (changed) {
    cartItems.value = [...cartItems.value];
    try {
      localStorage.setItem(cartKey, JSON.stringify(cartItems.value));
    } catch {}
  }
}
watch(() => props.validImages, sanitizeCartPreviews, { immediate: true });

const checkoutOpen = ref(false);
const filterOpen = ref(false);
const cartOpen = ref(window.innerWidth >= 768);

function addToCart(product) {
  if (isStoreClosed.value) return;
  const found = cartItems.value.find(
    i => i.product_id === product.id && i.store_id === props.currentStore.id
  );
  if (found) {
    const updatedItem = { ...found, quantity_mins: found.quantity_mins + 1, subtotal: found.price * (found.quantity_mins + 1) };
    cartItems.value.splice(cartItems.value.indexOf(found), 1, updatedItem);
  } else {
    cartItems.value = [...cartItems.value, {
      store_id: props.currentStore.id,
      product_id: product.id,
      sku: product.sku,
      slug: product.slug,
      name: product.name,
      price: Number(product.price),
      quantity_mins: 1,
      subtotal: Number(product.price),
      preview: product.images?.[0] ?? "",
    }];
  }
  notifyCartChange();
}



const activeCartItems = computed(() =>
  cartItems.value.filter(
    i => i.store_id === props.currentStore.id
  )
);

function replaceCartItems(newItems) {
  const others = cartItems.value.filter(
    i => i.store_id !== props.currentStore.id
  );
  cartItems.value = [...others, ...newItems]; // assign array baru supaya reactive
}


function handleSidebarUpdateItems(newItems) {
  const others = cartItems.value.filter(i => i.store_id !== currentStore.id);
  cartItems.value = [...others, ...newItems];
}


// misal di parent (Index.vue)
function updateCartQty({ product, quantity_mins }) {
  const idx = cartItems.value.findIndex(
    i => i.product_id === product.id && i.store_id === props.currentStore.id
  );
  if (idx !== -1) {
    // clone objek supaya reactive
    const updatedItem = { ...cartItems.value[idx], quantity_mins, subtotal: cartItems.value[idx].price * quantity_mins };
    cartItems.value.splice(idx, 1, updatedItem); // replace di array
    // Atau assign array baru untuk memastikan reactivity
    cartItems.value = [...cartItems.value];
    notifyCartChange();
  }
}



function removeFromCart(product) {
  cartItems.value = cartItems.value.filter(
    i => !(i.product_id === product.id && i.store_id === props.currentStore.id)
  );
  notifyCartChange();
}



function removeCartItem({ product_id, store_id }) {
  cartItems.value = cartItems.value.filter(
    i => !(i.product_id === product_id && i.store_id === store_id)
  );
}

function clearActiveStoreCart() {
  cartItems.value = cartItems.value.filter(
    i => Number(i.store_id) !== Number(props.currentStore.id)
  );
}






const totalItems = computed(() =>
  activeCartItems.value.reduce(
    (s, i) => s + Number(i.quantity_mins || 0),
    0
  )
);

const activeCartSubtotal = computed(() =>
  activeCartItems.value.reduce(
    (s, i) => s + Number(i.price || 0) * Number(i.quantity_mins || 0),
    0
  )
);

/* =========================
   TOAST KERANJANG (MOBILE)
========================= */
const showCartToast = ref(false);
const cartToastVisible = computed(
  () => showCartToast.value && totalItems.value > 0 && !cartOpen.value
);
let cartToastTimer = null;

function notifyCartChange() {
  clearTimeout(cartToastTimer);
  if (totalItems.value <= 0) {
    showCartToast.value = false;
    return;
  }
  showCartToast.value = true;
  cartToastTimer = setTimeout(() => {
    showCartToast.value = false;
  }, 4000);
}

function openCartFromToast() {
  clearTimeout(cartToastTimer);
  showCartToast.value = false;
  cartOpen.value = true;
}

onBeforeUnmount(() => {
  clearTimeout(cartToastTimer);
});


watch(
  cartItems,
  (v) => {
    try {
      localStorage.setItem(cartKey, JSON.stringify(v));
    } catch (e) {
      if (e.name === 'QuotaExceededError') {
        // Beri peringatan ke user
        toast.error("Penyimpanan penuh! Tolong hapus beberapa item di keranjang.");
      }
    }
  },
  { deep: true }
);

function openCheckout() {
  checkoutOpen.value = true;
}

function handleOrderDone() {
  clearActiveStoreCart();
  cartOpen.value = false;
}

/* =========================
   PERSIST LAST QUERY (PAGE MASUK)
========================= */
watch(
  () => ({
    search: searchInput.value,
    categories: selectedCategories.value,
    brands: selectedBrands.value,
    per_page: perPage.value,
    sort_by: sortBy.value,
    sort_direction: sortDirection.value,
    store: selectedStore.value,
    page: page.value,
  }),
  v => localStorage.setItem("ordernow_last_query", JSON.stringify(v)),
  { deep: true }
);

const inertiaPage = usePage();

watch(
  () => inertiaPage.url,
  () => {
    const params = new URLSearchParams(window.location.search);
    const newPage = Number(params.get("page")) || 1;

    if (page.value !== newPage) {
      page.value = newPage;
    }
  }
);

</script>



<style scoped>
.scroll-top-enter-active,
.scroll-top-leave-active {
  transition: opacity 0.3s ease, transform 0.3s ease;
}

.scroll-top-enter-from,
.scroll-top-leave-to {
  opacity: 0;
  transform: translateY(12px) scale(0.85);
}

.scroll-top-enter-to,
.scroll-top-leave-from {
  opacity: 1;
  transform: translateY(0) scale(1);
}

.cart-toast-enter-active,
.cart-toast-leave-active {
  transition: opacity 0.25s ease, transform 0.25s ease;
}

.cart-toast-enter-from,
.cart-toast-leave-to {
  opacity: 0;
  transform: translateY(16px);
}

.slide-filter-enter-active,
.slide-filter-leave-active {
  transition: transform 0.3s ease-in-out, opacity 0.3s ease-in-out;
}

.slide-filter-enter-from,
.slide-filter-leave-to {
  transform: translateX(100%);
  opacity: 0;
}

.slide-filter-enter-to,
.slide-filter-leave-from {
  transform: translateX(0);
  opacity: 1;
}
</style>