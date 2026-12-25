<template>
<transition name="fade">
  <div v-if="open" class="fixed inset-0 z-[999]" role="dialog" aria-modal="true" aria-label="Pilih Store">

    <!-- OVERLAY -->
    <div
      class="absolute inset-0 bg-black/60 backdrop-blur-sm"
      :style="{ opacity: overlayOpacity }"
      @click="overlayClose"
    ></div>

    <!-- MODAL WRAPPER -->
    <div class="relative z-[1000] flex items-end sm:items-center justify-center h-full sm:p-4 pointer-events-none">

      <div
        ref="cardRef"
        class="pointer-events-auto relative flex flex-col w-full sm:max-w-lg
               max-h-[92dvh] sm:max-h-[85dvh]
               bg-background text-foreground
               border border-border
               rounded-t-2xl sm:rounded-2xl
               shadow-2xl overflow-hidden will-change-transform"
        :style="{
          transform: `translateY(${dragY}px)`,
          transition: dragging ? 'none' : 'transform 0.28s cubic-bezier(0.22, 1, 0.36, 1)'
        }"
      >
        <!-- Grabber (mobile): geser untuk menutup -->
        <div
          class="sm:hidden flex justify-center pt-2.5 pb-1.5 touch-none select-none"
          :class="canClose ? 'cursor-grab active:cursor-grabbing' : ''"
          @pointerdown="onDragStart"
          @pointermove="onDragMove"
          @pointerup="onDragEnd"
          @pointercancel="onDragCancel"
          @lostpointercapture="onDragCancel"
        >
          <span class="h-1.5 w-12 rounded-full bg-gray-400/80 dark:bg-gray-500" :class="{ 'opacity-40': !canClose }"></span>
        </div>

        <!-- HEADER -->
        <div class="flex items-start justify-between gap-3 px-4 pt-3 pb-3 shrink-0">
          <div class="min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-muted-foreground">Lokasi Belanja</p>
            <h2 class="text-lg font-bold leading-tight">Pilih Store</h2>
          </div>
          <button
            v-if="canClose"
            type="button"
            @click="close"
            class="shrink-0 size-9 rounded-full flex items-center justify-center
                   text-muted-foreground hover:text-foreground hover:bg-muted
                   transition"
            title="Tutup"
            aria-label="Tutup"
          >
            <X class="size-5" />
          </button>
        </div>

        <!-- BODY (scrollable) -->
        <div class="flex-1 overflow-y-auto overscroll-contain px-4 pb-4">

          <!-- STORE AKTIF -->
          <Link
            v-if="activeStore"
            :href="`/${activeStore.partner?.slug}`"
            class="block w-full p-3 mb-4 rounded-xl
                   bg-gradient-to-br from-sky-500 via-blue-500 to-blue-600
                   text-white shadow-md
                   hover:brightness-105 active:scale-[0.99] transition"
          >
            <div class="flex items-center gap-3">
              <div class="size-11 shrink-0 rounded-lg bg-white/20 flex items-center justify-center">
                <Store class="size-6" />
              </div>
              <div class="min-w-0 flex-1">
                <p class="text-[11px] font-medium uppercase tracking-wide text-white/70">Store aktif</p>
                <p class="font-bold truncate">{{ activeStore.name }}</p>
                <p class="text-xs text-white/80 truncate">
                  <Phone class="inline size-3 -mt-0.5 me-1" />{{ activeStore.phone }}
                </p>
              </div>
              <div class="shrink-0 text-right">
                <p class="text-xs font-medium text-white/90 truncate max-w-[7rem]">{{ activeStore.partner?.name }}</p>
                <ExternalLink class="inline size-4 text-white/80" />
              </div>
            </div>
          </Link>

          <!-- PENCARIAN -->
          <div class="relative mb-3">
            <Search class="absolute left-3 top-1/2 -translate-y-1/2 size-4 text-muted-foreground pointer-events-none" />
            <input
              v-model="search"
              type="text"
              placeholder="Cari nama store, atau telepon..."
              class="w-full ps-9 pe-9 py-2.5 rounded-xl text-sm
                     bg-muted/50 border border-border
                     placeholder:text-muted-foreground
                     focus:outline-none focus:ring-2 focus:ring-primary/40 focus:border-primary
                     transition"
            />
            <button
              v-if="search"
              type="button"
              @click="search = ''"
              class="absolute right-2 top-1/2 -translate-y-1/2 size-6 rounded-full
                     flex items-center justify-center text-muted-foreground
                     hover:text-foreground hover:bg-muted transition"
              title="Hapus pencarian"
              aria-label="Hapus pencarian"
            >
              <X class="size-4" />
            </button>
          </div>

          <!-- DAFTAR STORE -->
          <div v-if="filteredStores.length" class="flex flex-col gap-2">
            <button
              v-for="store in filteredStores"
              :key="store.id"
              type="button"
              @click="select(store)"
              class="w-full text-left flex items-center gap-3 p-3 rounded-xl border transition
                     active:scale-[0.99]"
              :class="isActive(store)
                ? 'border-primary bg-primary/10'
                : 'border-border hover:bg-muted/60'"
            >
              <div
                class="size-10 shrink-0 rounded-lg flex items-center justify-center"
                :class="isActive(store) ? 'bg-primary text-primary-foreground' : 'bg-muted text-muted-foreground'"
              >
                <Store class="size-5" />
              </div>

              <div class="min-w-0 flex-1">
                <p class="font-semibold truncate">{{ store.name }}</p>
                <p class="text-xs italic text-muted-foreground truncate">{{ store.partner?.name }}</p>
                <p v-if="store.phone" class="text-xs text-muted-foreground truncate">
                  <Phone class="inline size-3 -mt-0.5 me-1" />{{ store.phone }}
                </p>
              </div>

              <div class="shrink-0 flex items-center gap-2">
                <span
                  v-if="storeCartCount[store.id]"
                  class="min-w-[22px] h-[22px] px-1 rounded-full bg-blue-500 text-white text-[11px]
                         flex items-center justify-center font-bold"
                  title="Jumlah item di keranjang store ini"
                >
                  {{ storeCartCount[store.id] }}
                </span>
                <span
                  v-if="isActive(store)"
                  class="size-6 rounded-full bg-primary text-primary-foreground flex items-center justify-center"
                >
                  <Check class="size-4" />
                </span>
              </div>
            </button>
          </div>

          <!-- KOSONG -->
          <div v-else class="py-10 text-center">
            <Store class="size-10 mx-auto text-muted-foreground/50" />
            <p class="mt-3 text-sm font-medium">Store tidak ditemukan</p>
            <p class="text-xs text-muted-foreground mt-1">Coba kata kunci lain.</p>
          </div>
        </div>

        <!-- FOOTER: MENU SEKUNDER -->
        <nav
          class="shrink-0 border-t border-border bg-background px-2 pt-1.5 pb-[max(0.375rem,env(safe-area-inset-bottom))]"
          aria-label="Menu utama"
        >
          <div class="grid grid-cols-3 gap-1 max-w-lg mx-auto">
            <Link
              v-for="item in menu"
              :key="item.href"
              :href="item.href"
              class="flex flex-col items-center justify-center gap-0.5 py-2 rounded-lg
                     text-[11px] font-medium transition"
              :class="isMenuActive(item.href)
                ? 'text-primary bg-primary/10'
                : 'text-muted-foreground hover:text-foreground hover:bg-muted'"
            >
              <component :is="item.icon" class="size-5" />
              <span>{{ item.label }}</span>
            </Link>
          </div>
        </nav>

      </div>
    </div>
  </div>
</transition>
</template>

<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import {
  X, ExternalLink, Search, Store, Home, NotepadText, User, Phone, Check
} from 'lucide-vue-next';
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';

const props = defineProps({
  open: Boolean,
  stores: { type: Array, default: () => [] },
  activeStore: { type: Object, default: null }
});

const emit = defineEmits(['update:open', 'select']);

const page = usePage();

const menu = [
  { label: 'Beranda', href: '/', icon: Home },
  { label: 'Transaksi', href: '/transaksi', icon: NotepadText },
  { label: 'Akun Saya', href: '/settings/profile', icon: User },
];

const hasSelectedStore = ref(false);

/* ===== Drag handle (mobile) ===== */
const cardRef = ref(null);
const dragY = ref(0);
const dragging = ref(false);
const drag = { startY: 0, startTime: 0 };

const overlayOpacity = computed(() => {
  const height = cardRef.value?.offsetHeight || 500;
  return Math.max(0.15, 1 - Math.max(0, dragY.value) / height);
});

function onDragStart(e) {
  if (!canClose.value) return;
  dragging.value = true;
  dragY.value = 0;
  drag.startY = e.clientY;
  drag.startTime = performance.now();
  e.currentTarget.setPointerCapture?.(e.pointerId);
}

function onDragMove(e) {
  if (!dragging.value) return;
  const delta = e.clientY - drag.startY;
  // Tarik ke bawah bebas, tarik ke atas dengan hambatan
  dragY.value = delta >= 0 ? delta : -(Math.sqrt(-delta) * 4);
}

let dragCloseTimer = null;

function clearDragCloseTimer() {
  clearTimeout(dragCloseTimer);
  dragCloseTimer = null;
}

function onDragEnd(e) {
  if (!dragging.value) return;
  dragging.value = false;

  const elapsed = Math.max(1, performance.now() - drag.startTime);
  const velocity = (e.clientY - drag.startY) / elapsed; // px per ms
  const height = cardRef.value?.offsetHeight || 500;
  const threshold = Math.min(120, height * 0.2);

  const shouldClose = canClose.value && (dragY.value > threshold || (velocity > 0.6 && dragY.value > 24));

  if (shouldClose) {
    dragY.value = height + 40;
    clearDragCloseTimer();
    dragCloseTimer = setTimeout(() => {
      emit('update:open', false);
      dragY.value = 0;
    }, 220);
  } else {
    dragY.value = 0;
  }
}

function onDragCancel() {
  if (!dragging.value) return;
  dragging.value = false;
  dragY.value = 0;
}

const search = ref("");
const cartItems = ref([]);
const CART_KEY = "ordernow_cart_v1";

const canClose = computed(() => hasSelectedStore.value || !!props.activeStore);

function isActive(store) {
  return props.activeStore && props.activeStore.id === store.id;
}

function isMenuActive(href) {
  const url = page.url || '';
  if (href === '/') return url === '/';
  return url.startsWith(href);
}

const filteredStores = computed(() => {
  const keyword = search.value.trim().toLowerCase();
  if (!keyword) return props.stores;

  return props.stores.filter(store =>
    store.name?.toLowerCase().includes(keyword) ||
    store.phone?.toLowerCase().includes(keyword) ||
    store.partner?.name?.toLowerCase().includes(keyword)
  );
});

function loadCart() {
  try {
    cartItems.value = JSON.parse(localStorage.getItem(CART_KEY) || "[]");
  } catch {
    cartItems.value = [];
  }
}

function close() {
  loadCart();
  dragY.value = 0;
  emit('update:open', false);
}

function overlayClose() {
  if (canClose.value) close();
}

function select(store) {
  clearDragCloseTimer();
  emit('select', store);
  emit('update:open', false);
}

watch(
  () => props.open,
  (open) => {
    if (open) {
      clearDragCloseTimer();
      loadCart();
      search.value = "";
      dragY.value = 0;
      dragging.value = false;
    }
  }
);

onMounted(() => {
  hasSelectedStore.value = !!localStorage.getItem('ordernow_selected_store');
  loadCart();
});

onBeforeUnmount(clearDragCloseTimer);

const storeCartCount = computed(() => {
  const map = {};
  for (const item of cartItems.value) {
    if (!item.store_id) continue;
    map[item.store_id] = (map[item.store_id] || 0) + Number(item.quantity_mins || 0);
  }
  return map;
});
</script>

<style scoped>
.fade-enter-active,
.fade-leave-active {
  transition: opacity 0.2s ease;
}

.fade-enter-from,
.fade-leave-to {
  opacity: 0;
}
</style>
