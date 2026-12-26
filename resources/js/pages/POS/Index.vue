<template>
  <div class="flex h-screen">
    <Toaster position="top-right" richColors />
    <!-- Sidebar Cart -->
    <CartSidebar
      v-model:items="cartItems"
      v-model:open="cartOpen"
      @checkout="openCheckout"
      @import-order="onImportOrder"
      @clear-group="clearActiveGroupCart"
    />

    <div class="flex-1 relative">
      <button
        v-if="!cartOpen"
        type="button"
        @click="cartOpen = true"
        class="hidden sm:flex cursor-pointer absolute -translate-1/2 top-1/2 left-1/2 z-20 bg-blue-500 text-white px-2 py-1 rounded-lg shadow-lg hover:bg-blue-600 transition-colors duration-300"
      >
        Buka CART
      </button>
    </div>

    <!-- Product list -->
    <div ref="scrollContainer" class="overflow-auto ms-auto w-full sm:w-[calc(100vw-20rem)] lg:w-[calc(100vw-24rem)] pb-16 bg-linear-to-br from-blue-200 to-green-300 dark:from-blue-950 dark:to-green-950 from-10% to-90%">
      <div class="sticky top-0 z-30 flex items-center gap-2 sm:gap-3 px-3 sm:px-4 py-3 mb-0.5 bg-white/75 dark:bg-gray-900/75 backdrop-blur-xl border-b border-black/5 dark:border-white/10 pt-[max(0.75rem,env(safe-area-inset-top))]">
        <!-- Tombol Cart (tampil saat cart tertutup) -->
        <button
          v-if="!cartOpen"
          type="button"
          aria-label="Buka keranjang"
          title="Buka keranjang"
          class="relative flex items-center justify-center h-11 w-11 shrink-0 rounded-xl bg-accent text-accent-foreground shadow-sm transition hover:bg-blue-50 hover:text-blue-600 dark:hover:bg-gray-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
          @click="cartOpen = true"
        >
          <span
            v-if="totalItems > 0"
            class="absolute -top-1.5 -right-1.5 min-w-5 h-5 px-1 flex items-center justify-center rounded-full bg-blue-500 text-white text-[11px] font-semibold ring-2 ring-white dark:ring-gray-900"
          >
            {{ totalItems }}
          </span>
          <ShoppingBasket class="size-5" />
        </button>

        <!-- Search pill -->
        <div
          class="flex-1 min-w-0 flex items-center h-12 rounded-xl bg-white/90 dark:bg-gray-900/80 border-2 shadow-sm transition focus-within:ring-2"
          :class="isScanMode
            ? 'border-red-500 focus-within:ring-red-200'
            : 'border-accent-foreground/15 focus-within:border-blue-500 focus-within:ring-blue-200'"
        >
          <span class="pl-3 pr-2 text-gray-400" aria-hidden="true">
            <Search class="size-5" />
          </span>
          <input
            v-model="searchInput"
            @input="!isScanMode && debouncedSearch()"
            @keydown.enter.prevent="isScanMode && handleScanEnter()"
            type="text"
            :placeholder="isScanMode ? 'Inputkan Kode' : 'Cari produk...'"
            :aria-label="isScanMode ? 'Input kode produk' : 'Cari produk'"
            class="flex-1 min-w-0 h-full bg-transparent outline-none text-base sm:text-sm placeholder:text-gray-400"
          />

          <!-- Tombol Reset (X) -->
          <button
            v-if="searchInput.length > 0"
            type="button"
            @click="resetSearch"
            aria-label="Reset pencarian"
            title="Reset pencarian"
            class="flex items-center justify-center h-11 w-11 shrink-0 rounded-lg text-gray-500 hover:bg-gray-100 hover:text-gray-800 dark:hover:bg-gray-800 dark:hover:text-gray-100 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
          >
            <X class="size-4" />
          </button>

          <!-- Tombol Filter -->
          <button
            type="button"
            @click="filterOpen = true"
            aria-label="Filter produk"
            title="Filter produk"
            class="relative flex items-center justify-center h-11 w-11 shrink-0 mr-0.5 rounded-lg text-gray-600 hover:bg-gray-100 hover:text-blue-600 dark:text-gray-300 dark:hover:bg-gray-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
          >
            <SlidersHorizontal class="size-5" />
            <span
              v-if="hasActiveFilters"
              class="absolute top-1.5 right-1.5 size-1.5 rounded-full bg-blue-500"
              aria-hidden="true"
            />
          </button>
        </div>

        <!-- Dashboard -->
        <Link
          :href="'/penjualan'"
          aria-label="Riwayat penjualan"
          title="Riwayat penjualan"
          class="flex items-center justify-center h-11 w-11 shrink-0 rounded-xl text-gray-600 dark:text-gray-300 hover:bg-white/70 hover:text-blue-600 dark:hover:bg-gray-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-blue-500"
        >
          <ScrollText class="size-5" />
        </Link>
      </div>




      <!-- Products -->
      <div
        v-if="products?.data?.length"
        class="grid grid-cols-2 xs:grid-cols-3 sm:grid-cols-3 lg:grid-cols-4 xl:grid-cols-5 gap-1.5 px-2 pt-2"
      >
        <ProductTile
          v-for="p in products.data"
          :key="p.id"
          :product="p"
          :cart-items="cartItems"
          @add="addToCart"
          @updateQty="updateCartQty"
          @remove="removeFromCart"
        />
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
          @click="resetFilters"
          class="mt-4 px-4 py-2 rounded-lg bg-blue-600 text-white text-sm font-medium hover:bg-blue-700 active:scale-95 transition"
        >
          Reset Pencarian & Filter
        </button>
      </div>

      <!-- Pagination -->
      <div class="flex justify-center mt-4" v-if="products?.links?.length > 3">
        <nav class="flex items-center gap-1 text-sm overflow-x-auto px-2 pb-3">

          <!-- First -->
          <Link
            v-if="products.links[1]?.url"
            :href="products.links[1].url"
            @click="scrollToTop"
            preserve-scroll
            preserve-state
            class="px-3 py-1 border rounded hover:bg-muted"
          >
            <ChevronsLeft class="w-4 h-4" />
          </Link>

          <!-- Number -->
          <template v-for="(link, i) in products.links.filter(l => /^\d+$/.test(l.label))" :key="i">
            <Link
              :href="link.url ?? '#'"
              @click="scrollToTop"
              preserve-scroll
              preserve-state
              class="px-3 py-1 border rounded"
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
            class="px-3 py-1 border rounded hover:bg-muted"
          >
            <ChevronsRight class="w-4 h-4" />
          </Link>

        </nav>
      </div>
      
      <!-- GROUP BUTTON -->
      <div class="fixed bottom-2 left-0 sm:left-[20rem] lg:left-[24rem] right-0 z-30 flex gap-2 px-3 overflow-x-auto no-scrollbar">
        <button
          v-for="g in groups"
          :key="g"
          @click="setGroup(g)"
          class="px-3 py-1 rounded-md text-xs text-nowrap font-semibold flex items-center gap-1 select-none"
          :class="{
            'bg-blue-500 text-white': activeGroup === g,
            'bg-gray-200 text-black dark:bg-gray-800 dark:text-white': activeGroup !== g
          }"          
        >
          Cart {{ g }}
          <Sparkles
            v-if="rawCart[branchId + '_' + g] && rawCart[branchId + '_' + g].length > 0"
            class="w-4 h-4"
            :class="{
              'text-white': activeGroup === g,
              'text-red-400': activeGroup !== g
            }"
          />
        </button>
        
        <Link href="/pembayaran" class="px-3 py-1 rounded-md text-xs text-nowrap font-semibold flex items-center gap-1 select-none bg-gray-200 text-black dark:bg-gray-800 dark:text-white">Pembayaran</Link>
        <Link href="/jurnal" class="px-3 py-1 rounded-md text-xs text-nowrap font-semibold flex items-center gap-1 select-none bg-gray-200 text-black dark:bg-gray-800 dark:text-white">Jurnal</Link>
        <Link href="/stok" class="px-3 py-1 rounded-md text-xs text-nowrap font-semibold flex items-center gap-1 select-none bg-gray-200 text-black dark:bg-gray-800 dark:text-white">Mutasi Stok</Link>
        <Link href="/produk" class="px-3 py-1 rounded-md text-xs text-nowrap font-semibold flex items-center gap-1 select-none bg-gray-200 text-black dark:bg-gray-800 dark:text-white">Atur Produk</Link>
        <button @click="toggleScanMode" class="px-3 py-1 rounded-md text-xs text-nowrap font-semibold flex items-center gap-1 select-none bg-gray-200 text-black dark:bg-gray-800 dark:text-white">Mode</button>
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
                v-if="hasActiveFilters"
                @click="resetFilters"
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
                <option value="name">Nama Produk</option>
                <option value="price">Harga</option>
                <option value="created_at">Tanggal Dibuat</option>
                <option value="updated_at">Tanggal Diubah</option>
              </select>

              <select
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

    <!-- Checkout Modal -->
    <CheckoutModal
      v-model:open="checkoutOpen"
      v-model:customerID="checkoutCustomerID"
      v-model:notes="checkoutNotes"
      v-model:paymentMethod="checkoutPaymentMethod"
      v-model:date="checkoutDate"
      v-model:orderType="checkoutOrderType"
      v-model:userAlias="checkoutUserAlias"
      v-model:ongkirId="checkoutOngkirId"
      :cart-key="activeCartKey"
      :items="cartItems"
      :users="users"
      :ongkos-kirim="props.ongkosKirim"
      @done="onCheckoutDone"
    />
  </div>
</template>

<script setup>
import { ref, watch, computed, onMounted, onBeforeUnmount } from "vue";
import { router, Link, usePage } from "@inertiajs/vue3";
import ProductTile from "@/Components/ProductTile.vue";
import CartSidebar from "@/Components/CartSidebar.vue";
import CheckoutModal from "@/Components/CheckoutModal.vue";
import { ShoppingBasket, ChevronsLeft, ChevronsRight, SlidersHorizontal, Sparkles, ScrollText, SearchX, Search, X } from "lucide-vue-next";
import { Toaster, toast } from "vue-sonner";
import "vue-sonner/style.css";

import dayjs from "dayjs";
import utc from "dayjs/plugin/utc";
import timezone from "dayjs/plugin/timezone";
import customParseFormat from "dayjs/plugin/customParseFormat";

dayjs.extend(customParseFormat);
dayjs.extend(utc);
dayjs.extend(timezone);

// ======================================================
// PROPS
// ======================================================
const props = defineProps({
  products: Object,
  allProductForText: Object,
  search: { type: String, default: "" },
  users: Array,
  categories: Array,
  brands: Array,
  ongkosKirim: { type: Array, default: () => [] },
});


// Ambil branch_id dari user yang login (Inertia shared props)
const branchId = computed(() => usePage().props.auth.user.branch_id);

// ======================================================
// QUERY STATE (SINGLE SOURCE OF TRUTH)
// ======================================================
function readQuery(search) {
  const params = new URLSearchParams(search);
  const parseIds = (value) => (value ? value.split(",").map(Number) : []);

  return {
    page: Number(params.get("page")) || 1,
    perPage: Number(params.get("per_page")) || 100,
    sortBy: params.get("sort_by") || "updated_at",
    sortDirection: params.get("sort_direction") || "desc",
    search: params.get("search") || "",
    categories: parseIds(params.get("categories")),
    brands: parseIds(params.get("brands")),
  };
}

const initialQuery = readQuery(window.location.search);
const page = ref(initialQuery.page);
const perPage = ref(initialQuery.perPage);
const sortBy = ref(initialQuery.sortBy);
const sortDirection = ref(initialQuery.sortDirection);
const searchInput = ref(initialQuery.search || props.search || "");
const selectedCategories = ref(initialQuery.categories);
const selectedBrands = ref(initialQuery.brands);

// ======================================================
// SCROLL
// ======================================================
const scrollContainer = ref(null);

onBeforeUnmount(() => {
  clearTimeout(timeout);
  if (scrollContainer.value) {
    localStorage.setItem("pos_scroll", scrollContainer.value.scrollTop);
  }
});

onMounted(() => {
  const saved = localStorage.getItem("pos_scroll");
  if (scrollContainer.value && saved) {
    scrollContainer.value.scrollTop = Number(saved);
  }
});

function scrollToTop() {
  requestAnimationFrame(() => {
    if (scrollContainer.value) {
      scrollContainer.value.scrollTop = 0;
    }
  });
}

// ======================================================
// QUERY BUILDER (WAJIB)
// ======================================================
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

// ======================================================
// FILTER / SORT / PER PAGE
// ======================================================
function applyFilters() {
  page.value = 1;
  router.get("/pos", buildQuery({ page: 1 }), {
    preserveState: true,
    preserveScroll: true,
    replace: true,
  });
}

function setPerPage(n) {
  perPage.value = n;
  page.value = 1;
  applyFilters();
}

function toggleCategory(id) {
  const i = selectedCategories.value.indexOf(id);
  i > -1
    ? selectedCategories.value.splice(i, 1)
    : selectedCategories.value.push(id);
  applyFilters();
}

function toggleBrand(id) {
  const i = selectedBrands.value.indexOf(id);
  i > -1
    ? selectedBrands.value.splice(i, 1)
    : selectedBrands.value.push(id);
  applyFilters();
}

const hasActiveFilters = computed(() =>
  searchInput.value !== "" ||
  selectedCategories.value.length > 0 ||
  selectedBrands.value.length > 0 ||
  perPage.value !== 100 ||
  sortBy.value !== "updated_at" ||
  sortDirection.value !== "desc"
);

function resetFilters() {
  clearTimeout(timeout);
  searchInput.value = "";
  selectedCategories.value = [];
  selectedBrands.value = [];
  perPage.value = 100;
  sortBy.value = "updated_at";
  sortDirection.value = "desc";
  page.value = 1;
  applyFilters();
}

// ======================================================
// SEARCH (DEBOUNCE)
// ======================================================
let timeout = null;

function debouncedSearch() {
  clearTimeout(timeout);
  timeout = setTimeout(() => {
    page.value = 1;
    router.get("/pos", buildQuery({ page: 1 }), {
      preserveState: true,
      replace: true,
    });
  }, 500);
}

function resetSearch() {
  clearTimeout(timeout);
  searchInput.value = "";
  applyFilters();
}

// ======================================================
// SYNC QUERY STATE FROM INERTIA URL
// ======================================================
const inertiaPage = usePage();

watch(
  () => inertiaPage.url,
  (url) => {
    clearTimeout(timeout);
    const query = readQuery(url.split("?")[1] || "");
    page.value = query.page;
    perPage.value = query.perPage;
    sortBy.value = query.sortBy;
    sortDirection.value = query.sortDirection;
    searchInput.value = query.search;
    selectedCategories.value = query.categories;
    selectedBrands.value = query.brands;
  }
);

// ======================================================
// CART (TIDAK DIUBAH)
// ======================================================

const cartKey = "pos_cart_v1";
const cartOpen = ref(window.innerWidth >= 640);
const filterOpen = ref(false);
const checkoutOpen = ref(false);
const checkoutCustomerID = ref(null);
const checkoutNotes = ref("");
const checkoutPaymentMethod = ref("cash");
const checkoutDate = ref("");
const checkoutOrderType = ref("");
const checkoutUserAlias = ref("");
const checkoutOngkirId = ref(null);

const groups = ["A","B","C","D","E","F","G"];
const activeGroup = ref(localStorage.getItem("pos_cart_activeGroup") || "A");

// Fungsi pembantu untuk membuat key unik (misal: "1_A", "1_B")
const getActiveKey = (groupName) => `${branchId.value}_${groupName}`;

// Key cart aktif (dipakai juga oleh CheckoutModal untuk simpan data modal per cart)
const activeCartKey = computed(() => getActiveKey(activeGroup.value));

// Ambil semua cart dari localStorage
const rawCart = JSON.parse(localStorage.getItem(cartKey) || "{}");

// Struktur cart di localStorage:
// { A: [...items], B: [...], C: [...], D: [...], E: [...] }
// Jika belum ada, inisialisasi
const cartItems = ref(rawCart[getActiveKey(activeGroup.value)] || []);

// Simpan ke localStorage
function saveCart() {
  // Simpan cartItems ke dalam key unik branch_group
  const key = getActiveKey(activeGroup.value);
  rawCart[key] = cartItems.value;
  
  localStorage.setItem(cartKey, JSON.stringify(rawCart));
  localStorage.setItem("pos_cart_activeGroup", activeGroup.value);
}

// ==========================
// CHANGE GROUP
// ==========================
function setGroup(g) {
  if (!groups.includes(g)) return;
  
  // 1. Simpan data grup lama sebelum pindah
  saveCart();
  
  // 2. Update grup aktif
  activeGroup.value = g;
  
  // 3. Muat data baru berdasarkan key unik branch_grup
  const newKey = getActiveKey(g);
  cartItems.value = rawCart[newKey] || [];
  
  localStorage.setItem("pos_cart_activeGroup", activeGroup.value);
}

function addToCart(product) {
  const found = cartItems.value.find(i => i.product_id === product.id);
  if (found) {
    found.quantity_mins++;
    found.subtotal = found.quantity_mins * found.price;
  } else {
    cartItems.value.push({
      branch_id: branchId.value,
      product_id: product.id,
      sku: product.sku,
      name: product.name,
      price: Number(product.price),
      quantity_mins: 1,
      subtotal: Number(product.price),
      slug: product.slug,
      group: activeGroup.value
    });
  }
  saveCart();
}

function updateCartQty({ product, quantity_mins }) {
  const found = cartItems.value.find(i => i.product_id === product.id);
  if (found) {
    found.quantity_mins = quantity_mins;
    found.subtotal = found.price * quantity_mins;
    saveCart();
  }
}

function removeFromCart(product) {
  cartItems.value = cartItems.value.filter(i => i.product_id !== product.id);
  saveCart();
}

const totalItems = computed(() =>
  cartItems.value.reduce((s, i) => s + Number(i.quantity_mins || 0), 0)
);

// WATCHERS sync ke localStorage
watch(
  cartItems, 
  () => {
    try {
      saveCart();
    } catch (e) {
      if (e.name === 'QuotaExceededError') {
        toast.error("Gagal menyimpan! Memori Browser Penuh. Mohon hapus beberapa keranjang yang tidak terpakai.");
      }
    }
  }, 
  { deep: true }
);

// Hapus seluruh items di group aktif
function clearActiveGroupCart() {
  cartItems.value = [];
  saveCart(); // pastikan tersimpan di localStorage
}


function openCheckout() {
  checkoutOpen.value = true;
}

function onCheckoutDone() {
  cartItems.value = [];
  checkoutOpen.value = false;
}

watch(branchId, (newBranchId) => {
  if (newBranchId) {
    // Saat branch berubah, muat data yang sesuai dengan branch baru tersebut
    const key = `${newBranchId}_${activeGroup.value}`;
    cartItems.value = rawCart[key] || [];
  }
});

////  SCANNER SUPPORT (ENTER KEY) ////

const isScanMode = ref(false);

function toggleScanMode() {
  isScanMode.value = !isScanMode.value;
}

function handleScanEnter() {
  if (!searchInput.value) return;

  const keyword = searchInput.value.trim().toLowerCase();

  // Coba cari by SKU dulu
  let found = props.allProductForText.find(p =>
    p.sku && p.sku.toLowerCase() === keyword
  );

  // Jika tidak ketemu by SKU, coba cari by Barcode
  if (!found) {
    found = props.allProductForText.find(p =>
      p.barcode && p.barcode.toLowerCase() === keyword
    );
  }

  if (!found) {
    toast.error(`Kode "${searchInput.value.trim()}" tidak ditemukan.`);
    return;
  }

  addToCart(found);

  searchInput.value = "";
}

// ======================================================
// PERSIST LAST QUERY
// ======================================================
watch(
  () => [
    searchInput.value,
    selectedCategories.value,
    selectedBrands.value,
    perPage.value,
    sortBy.value,
    sortDirection.value,
    props.products?.current_page,
  ],
  () => {
    localStorage.setItem(
      "pos_last_query",
      JSON.stringify({
        search: searchInput.value,
        categories: selectedCategories.value,
        brands: selectedBrands.value,
        per_page: perPage.value,
        sort_by: sortBy.value,
        sort_direction: sortDirection.value,
        page: props.products?.current_page ?? 1,
      })
    );
  },
  { deep: true }
);

// ================================================
// ORDER TEXT IMPORT (FINAL)
// ================================================

// Ambil blok antara DAFTAR PESANAN : dan ========
function extractOrderBlock(text) {
  const regex = /DAFTAR PESANAN\s*:([\s\S]*?)(?=^=+|(?![\s\S]))/m;
  const match = text.match(regex);
  return match ? match[1].trim() : "";
}

// Ambil data customer: username member, tipe umum, atas nama, dan nama polos
function extractCustomerInfo(text) {
  if (typeof text !== "string") return { member: null, umum: false, alias: null, plain: null };

  const clean = text
    .replace(/\r\n/g, "\n")
    .replace(/\r/g, "\n")
    .trim();

  const match = clean.match(/Customer\s*:\s*([^\n]+)/i);
  if (!match) return { member: null, umum: false, alias: null, plain: null };

  const line = match[1].trim();
  const memberMatch = line.match(/^(.+?)\s*\(\s*member\s*\)/i);
  const aliasMatch = line.match(/-\s*atas nama\s+(.+)$/i);

  const member = memberMatch ? memberMatch[1].trim() : null;
  let alias = aliasMatch ? aliasMatch[1].trim() : null;
  let umum = /customer umum/i.test(line);
  let plain = null;

  // Format lama: "Customer : Zahara" = nama atas nama, customer umum
  if (!member && !alias && !umum && line && line !== "-") {
    plain = line;
  }

  return { member, umum, alias, plain };
}



// Ambil notes
function extractNotes(text) {
  const match = text.match(/CATATAN\s*:(.*?)(?=====+)/si);
  const val = match ? match[1].trim() : "";
  return val === "-" ? "" : val;
}

// Ambil tujuan pengiriman (OrderNow Delivery): "Kirim ke : Kendal-Weleri-Nawangsari"
function extractKirimKe(text) {
  const match = text.match(/KIRIM\s*KE\s*:\s*([^\n]+)/i);
  return match ? match[1].trim() : "";
}

// Ambil payment method
function extractPayment(text) {
  const match = text.match(/PEMBAYARAN\s*:\s*([^\n]+)/i);
  return match ? normalizePaymentMethod(match[1]) : "cash";
}

// Ambil tanggal
function extractDate(text) {
  if (!text) return "";

  const match = text.match(
    /Pesan\s*untuk\s*:\s*([0-9\/:\s]+)/i
  );

  return match ? match[1].trim() : "";
}


// Ambil jenis pesanan
function extractOrderType(text) {
  if (!text) return null;

  const match = text.match(/Jenis Pesanan\s*:\s*([^\n]+)/i);
  if (!match) return null;

  const raw = match[1].trim().toLowerCase();

  if (raw.includes("dine")) return "dine_in";
  if (raw.includes("self")) return "self_pickup";
  if (raw.includes("pickup")) return "self_pickup";
  if (raw.includes("delivery")) return "delivery";

  return null;
}


function normalizeDate(raw) {
  if (!raw) {
    return dayjs().format("YYYY-MM-DDTHH:mm");
  }

  const cleaned = raw.replace(/\s+/g, " ").trim();

  const parsed = dayjs(
    cleaned,
    [
      "DD/MM/YYYY HH:mm",
      "D/M/YYYY HH:mm",
      "DD/MM/YYYY H:mm",
      "D/M/YYYY H:mm",
      "DD/MM/YYYY HH.mm",
    ],
    true
  );

  return parsed.isValid()
    ? parsed.format("YYYY-MM-DDTHH:mm")
    : null;
}

function normalizePaymentMethod(method) {
  if (!method) return "cash";

  const clean = method.toLowerCase().trim();

  if (clean.includes("cash")) return "cash";
  if (clean.includes("transfer")) return "transfer";
  if (clean.includes("bank")) return "bank";
  if (clean.includes("ewallet")) return "ewallet";
  if (clean.includes("qris")) return "qris";

  return "cash"; // default
}

// Pecah item → format utama: baris "SKU Nama Produk" lalu baris "x jumlah"
function parseOrderItems(block) {
  const lines = block
    .split(/\r?\n/)
    .map(l => l.trim())
    .filter(l => l.length > 0 && !/^[-=_:|]+$/.test(l));

  // Baris qty boleh diikuti harga, contoh: "x 4 = Rp 168.000"
  const priceSuffix = "(?:\\s*[=:]\\s*(?:Rp\\.?\\s*)?[\\d.,]+)?";
  const qtyLineRegex = new RegExp(
    "^(?:(?:x|×|\\*)\\s*(\\d+)|(\\d+)\\s*(?:x|×|\\*)|(?:qty|jumlah)\\s*[:=]?\\s*(\\d+)|(\\d+))\\s*(?:pcs|pc|buah|bks|pack|unit)?" + priceSuffix + "$",
    "i"
  );
  const inlineQtyRegex = new RegExp(
    "\\s+(?:(?:x|×|\\*)\\s*(\\d+)|(\\d+)\\s*(?:x|×|\\*))\\s*(?:pcs|pc|buah|bks|pack|unit)?" + priceSuffix + "$",
    "i"
  );

  const items = [];
  let current = null;

  for (const line of lines) {
    const qtyLine = line.match(qtyLineRegex);
    if (qtyLine) {
      const qty = Number(qtyLine[1] || qtyLine[2] || qtyLine[3] || qtyLine[4]) || 1;
      if (current) current.qty = qty;
      continue;
    }

    // === AMBIL SKU: KATA PERTAMA SAJA ===
    const skuMatch = line.match(/^(\S+)(?:\s+[-:|]\s*|\s+)?(.*)$/);
    if (!skuMatch) continue;

    const sku = skuMatch[1];
    let name = (skuMatch[2] || "").trim();
    let qty = 1;

    const inlineQty = name.match(inlineQtyRegex);
    if (inlineQty) {
      qty = Number(inlineQty[1] || inlineQty[2]) || 1;
      name = name.slice(0, inlineQty.index).trim();
    }

    current = { sku, name, qty };
    items.push(current);
  }

  return items;
}


// Cocokkan kode item dengan SKU atau slug produk (tanpa kemiripan nama)
function findBestMatch(code, products) {
  const key = String(code || "").trim().toLowerCase();
  if (!key) return null;

  return products.find(p => {
    const sku = String(p.sku || "").trim().toLowerCase();
    const slug = String(p.slug || "").trim().toLowerCase();
    return sku === key || slug === key;
  }) || null;
}

function findUserByUsername(username, users) {
  if (!username || !Array.isArray(users)) return null;

  return users.find(
    u => u.username && u.username.toLowerCase() === username.toLowerCase()
  ) || null;
}



// Emit dari CartSidebar → proses order text → isi modal
function onImportOrder(orderText) {
  if (!orderText) return;

  // Parse block & items
  const block = extractOrderBlock(orderText);
  const items = parseOrderItems(block);

  const unmatched = [];

  items.forEach(item => {
    const best = findBestMatch(item.sku, props.allProductForText);
    if (!best) {
      unmatched.push(`${item.sku}${item.name ? ` ${item.name}` : ""}`.trim());
      return;
    }
    const qty = Math.max(1, Number(item.qty) || 1);
    const found = cartItems.value.find(i => i.product_id === best.id);

    if (found) {
      updateCartQty({ product: best, quantity_mins: found.quantity_mins + qty });
    } else {
      addToCart(best);
      if (qty > 1) updateCartQty({ product: best, quantity_mins: qty });
    }
  });

  if (unmatched.length > 0) {
    toast.error(`Produk tidak ditemukan: ${unmatched.join(", ")}`);
  }

  // Ambil notes, payment, date, orderType
  const rawDate = extractDate(orderText);
  const normalized = rawDate ? normalizeDate(rawDate) : null;

  checkoutDate.value = normalized;
  checkoutNotes.value = extractNotes(orderText) || "";
  checkoutPaymentMethod.value = extractPayment(orderText) || "cash";
  checkoutOrderType.value = extractOrderType(orderText) ?? null;

  // ===== KIRIM KE (khusus Delivery) =====
  const kirimKe = extractKirimKe(orderText);
  if (kirimKe && (checkoutOrderType.value === "delivery" || checkoutOrderType.value === "delivery_m")) {
    const normalized = kirimKe.trim().toLowerCase();
    const match = (props.ongkosKirim || []).find(
      (o) => String(o.label || "").trim().toLowerCase() === normalized
    );
    checkoutOngkirId.value = match ? match.id : null;
  } else {
    checkoutOngkirId.value = null;
  }

  // ===== CUSTOMER AUTO SELECT =====
  const customerInfo = extractCustomerInfo(orderText);

  let memberUsername = customerInfo.member;

  // Nama polos: coba cocokkan username dulu
  if (!memberUsername && customerInfo.plain) {
    if (findUserByUsername(customerInfo.plain, props.users)) {
      memberUsername = customerInfo.plain;
    }
  }

  if (memberUsername) {
    const user = findUserByUsername(memberUsername, props.users);

    if (user) {
      checkoutCustomerID.value = user.id;
    }
  } else if (customerInfo.umum || customerInfo.plain || customerInfo.alias) {
    const umum = props.users?.find(
      u => u.name?.toLowerCase() === "customer umum"
    );

    if (umum) {
      checkoutCustomerID.value = umum.id;
    }
  }

  // Atas nama: dari "- atas nama X", atau nama polos yang bukan username member
  checkoutUserAlias.value =
    customerInfo.alias ||
    (customerInfo.plain && !memberUsername ? customerInfo.plain : "");


}


</script>



<style scoped>

/* sembunyikan scrollbar tapi tetap bisa scroll */
.no-scrollbar::-webkit-scrollbar {
  display: none;
}

/* Firefox */
.no-scrollbar {
  -ms-overflow-style: none;  /* IE & Edge */
  scrollbar-width: none;     /* Firefox */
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