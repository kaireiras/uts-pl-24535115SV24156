<script setup>
import { ref, reactive, onMounted, onUnmounted, computed } from 'vue';
import api from '../api';

const portfolioData = ref({
  about: {
    title: 'Loading...',
    bio: 'Memuat data profil...',
  },
  me_photo: null,
  featured_project: null,
  all_projects: [],
});
const isLoading = ref(true);

const highestZIndex = ref(10);

// State penampung waktu real-time
const currentTime = ref('');
let timer = null;

// State input pencarian di jendela Works
const worksSearchQuery = ref('');

// ==========================================
// STATE & METODE TESTIMONIALS (GUESTBOOK)
// ==========================================
const testimonials = ref([]);
const isLoadingTestimonials = ref(false);
const isSubmittingTestimonial = ref(false);
const testimonialSuccess = ref('');
const testimonialErrors = ref({});
const testimonialGeneralError = ref('');

const testimonialForm = reactive({
  author_name: '',
  author_email: '',
  role_company: '',
  rating: 5,
  message: '',
});

// ==========================================
// STATE & METODE SLIDER FOTO (CAROUSEL)
// ==========================================
const currentPhotoIndex = ref(0);

// Menormalkan data foto dari backend menjadi array
const photoList = computed(() => {
  const photo = portfolioData.value.me_photo;
  if (!photo) return [];

  // Jika berbentuk string JSON
  if (typeof photo === 'string' && (photo.startsWith('[') || photo.startsWith('{'))) {
    try {
      const parsed = JSON.parse(photo);
      return Array.isArray(parsed) ? parsed : [parsed];
    } catch (e) {
      return [photo];
    }
  }

  // Jika sudah berupa array
  if (Array.isArray(photo)) {
    return photo;
  }

  // Jika berupa string URL tunggal
  return [photo];
});

function nextPhoto() {
  if (photoList.value.length === 0) return;
  currentPhotoIndex.value = (currentPhotoIndex.value + 1) % photoList.value.length;
}

function prevPhoto() {
  if (photoList.value.length === 0) return;
  currentPhotoIndex.value = (currentPhotoIndex.value - 1 + photoList.value.length) % photoList.value.length;
}

function setPhotoIndex(index) {
  currentPhotoIndex.value = index;
}

// Memastikan URL valid ke port 8000
function getFullPhotoUrl(url) {
  if (!url) return '';
  return url.startsWith('http') ? url : `http://localhost:8000${url}`;
}

// Filter daftar proyek berdasarkan input judul atau deskripsi
const filteredWorks = computed(() => {
  const list = portfolioData.value.all_projects || [];
  if (!worksSearchQuery.value.trim()) {
    return list;
  }
  const query = worksSearchQuery.value.toLowerCase();
  return list.filter(
    (item) =>
      item.title.toLowerCase().includes(query) ||
      (item.description && item.description.toLowerCase().includes(query))
  );
});

// Fungsi memperbarui jam
function updateClock() {
  const now = new Date();
  const hours = String(now.getHours()).padStart(2, '0');
  const minutes = String(now.getMinutes()).padStart(2, '0');
  const seconds = String(now.getSeconds()).padStart(2, '0');
  currentTime.value = `${hours}:${minutes}:${seconds} [WIB]`;
}

// State penampung posisi, ukuran, dan status jendela
const windows = reactive({
  about: {
    isOpen: true,
    top: 120,
    left: 200,
    zIndex: 10,
  },
  project: {
    isOpen: true,
    top: 200,
    left: 320,
    zIndex: 11,
  },
  works: {
    isOpen: false,
    top: 150,
    left: 280,
    zIndex: 12,
  },
  photo: {
    isOpen: false,
    top: 100,
    left: 400,
    zIndex: 13,
  },
  testimonials: {
    isOpen: false,
    top: 90,
    left: 300,
    zIndex: 14,
  },
});

// Penempatan posisi jendela di tengah layar secara proporsional
function centerWindows() {
  const screenW = window.innerWidth;
  const screenH = window.innerHeight;

  const midX = screenW / 2;
  const midY = screenH / 2;

  // Window About (Lebar 350px)
  windows.about.left = Math.max(20, midX - 260);
  windows.about.top = Math.max(50, midY - 180);

  // Window Featured Project (Lebar 320px)
  windows.project.left = Math.max(40, midX - 80);
  windows.project.top = Math.max(70, midY - 90);

  // Window Works (Lebar 420px)
  windows.works.left = Math.max(30, midX - 210);
  windows.works.top = Math.max(60, midY - 140);

  // Window Photo me.jpg (Lebar 300px)
  windows.photo.left = Math.max(50, midX + 160);
  windows.photo.top = Math.max(60, midY - 160);

  // Window Testimonials (Lebar 440px)
  windows.testimonials.left = Math.max(30, midX - 220);
  windows.testimonials.top = Math.max(55, midY - 190);
}

// Ambil bundle data dari Laravel API
async function fetchPortfolioData() {
  try {
    const response = await api.get('/portfolio-data');
    portfolioData.value = response.data;
  } catch (error) {
    console.error('Gagal mengambil data dari Laravel:', error);
  } finally {
    isLoading.value = false;
  }
}

// Ambil ulasan yang sudah disetujui
async function fetchTestimonials() {
  isLoadingTestimonials.value = true;
  try {
    const response = await api.get('/testimonials');
    testimonials.value = response.data.data || [];
  } catch (error) {
    console.error('Gagal mengambil ulasan:', error);
  } finally {
    isLoadingTestimonials.value = false;
  }
}

// Kirim ulasan baru dari pengunjung
async function submitTestimonial() {
  isSubmittingTestimonial.value = true;
  testimonialSuccess.value = '';
  testimonialErrors.value = {};
  testimonialGeneralError.value = '';

  try {
    const response = await api.post('/testimonials', {
      author_name: testimonialForm.author_name,
      author_email: testimonialForm.author_email,
      role_company: testimonialForm.role_company || null,
      rating: Number(testimonialForm.rating),
      message: testimonialForm.message,
    });

    testimonialSuccess.value =
      response.data?.message || 'Ulasan berhasil dikirim dan menunggu persetujuan admin.';
    testimonialForm.author_name = '';
    testimonialForm.author_email = '';
    testimonialForm.role_company = '';
    testimonialForm.rating = 5;
    testimonialForm.message = '';
  } catch (error) {
    if (error.response?.status === 422) {
      testimonialErrors.value = error.response.data?.errors || {};
      testimonialGeneralError.value =
        error.response.data?.message || 'Validasi gagal. Periksa kembali isian Anda.';
    } else {
      testimonialGeneralError.value = 'Terjadi kesalahan saat mengirim ulasan.';
    }
  } finally {
    isSubmittingTestimonial.value = false;
  }
}

// Buka jendela dan bawa ke layer terdepan
function openWindow(key) {
  windows[key].isOpen = true;
  bringToFront(key);
}

// Tutup jendela
function closeWindow(key) {
  windows[key].isOpen = false;
}

// Naikkan z-index jendela yang aktif
function bringToFront(key) {
  highestZIndex.value++;
  windows[key].zIndex = highestZIndex.value;
}

// Drag handler jendela
function startDrag(key, event) {
  bringToFront(key);
  const startX = event.clientX;
  const startY = event.clientY;
  const initialLeft = windows[key].left;
  const initialTop = windows[key].top;

  function onMouseMove(e) {
    windows[key].left = initialLeft + (e.clientX - startX);
    windows[key].top = initialTop + (e.clientY - startY);
  }

  function onMouseUp() {
    window.removeEventListener('mousemove', onMouseMove);
    window.removeEventListener('mouseup', onMouseUp);
  }

  window.addEventListener('mousemove', onMouseMove);
  window.addEventListener('mouseup', onMouseUp);
}

onMounted(() => {
  centerWindows();
  fetchPortfolioData();
  fetchTestimonials();

  // Jalankan jam real-time
  updateClock();
  timer = setInterval(updateClock, 1000);
});

onUnmounted(() => {
  if (timer) clearInterval(timer);
});
</script>

<template>
  <div class="os-container">
    <!-- Header / Top Bar -->
    <header>
      <div><strong>kaireiras</strong></div>
      <div class="nav-links">
        <span @click="openWindow('about')">Home</span>
        <span @click="openWindow('works')">Works</span>
        <span @click="openWindow('testimonials')">Guestbook</span>
        <span @click="openWindow('about')">About</span>
      </div>
      <div>{{ currentTime }}</div>
    </header>

    <main class="desktop">
      <!-- Shortcut Icons Desktop -->
      <div class="desktop-icons">
        <button class="icon-btn" @click="openWindow('about')">📁 About Me</button>
        <button class="icon-btn" @click="openWindow('project')">📄 Featured Project</button>
        <button class="icon-btn" @click="openWindow('works')">💼 Works Gallery</button>
        <button class="icon-btn" @click="openWindow('photo')">🖼️ me.jpg</button>
        <button class="icon-btn" @click="openWindow('testimonials')">💬 Guestbook</button>
      </div>

      <!-- Jendela 1: About -->
      <div
        v-show="windows.about.isOpen"
        class="window"
        :style="{
          top: windows.about.top + 'px',
          left: windows.about.left + 'px',
          zIndex: windows.about.zIndex,
          width: '350px'
        }"
        @mousedown="bringToFront('about')"
      >
        <div class="window-header" @mousedown="startDrag('about', $event)">
          <span>{{ portfolioData.about?.title || 'About' }}</span>
          <button class="close-btn" @click.stop="closeWindow('about')">✕</button>
        </div>
        <div class="window-content">
          <p>{{ portfolioData.about?.bio || 'Tidak ada deskripsi.' }}</p>
        </div>
      </div>

      <!-- Jendela 2: Featured Project -->
      <div
        v-show="windows.project.isOpen"
        class="window"
        :style="{
          top: windows.project.top + 'px',
          left: windows.project.left + 'px',
          zIndex: windows.project.zIndex,
          width: '320px'
        }"
        @mousedown="bringToFront('project')"
      >
        <div class="window-header" @mousedown="startDrag('project', $event)">
          <span>{{ portfolioData.featured_project?.title || 'Featured Article' }}</span>
          <button class="close-btn" @click.stop="closeWindow('project')">✕</button>
        </div>
        <div class="window-content">
          <div v-if="isLoading">
            <p>Memuat data proyek...</p>
          </div>
          <div v-else-if="portfolioData.featured_project">
            <p>{{ portfolioData.featured_project.description }}</p>
            <a
              v-if="portfolioData.featured_project.link"
              :href="portfolioData.featured_project.link"
              target="_blank"
              class="project-link"
            >
              Lihat Proyek &rarr;
            </a>
          </div>
          <div v-else>
            <p>Belum ada proyek yang ditampilkan.</p>
          </div>
        </div>
      </div>

      <!-- Jendela 3: Works -->
      <div
        v-show="windows.works.isOpen"
        class="window"
        :style="{
          top: windows.works.top + 'px',
          left: windows.works.left + 'px',
          zIndex: windows.works.zIndex,
          width: '420px'
        }"
        @mousedown="bringToFront('works')"
      >
        <div class="window-header" @mousedown="startDrag('works', $event)">
          <span>Works ({{ filteredWorks.length }})</span>
          <button class="close-btn" @click.stop="closeWindow('works')">✕</button>
        </div>
        <div class="window-content works-scroll">
          <!-- Input Bar Pencarian Retro -->
          <div class="works-search-wrap">
            <input
              v-model="worksSearchQuery"
              type="text"
              placeholder="> cari project..."
              class="works-search-input"
            />
          </div>

          <div v-if="isLoading">
            <p>Memuat daftar project...</p>
          </div>
          <div v-else-if="filteredWorks.length > 0">
            <div
              v-for="item in filteredWorks"
              :key="item.id"
              class="works-item"
            >
              <div class="works-item-header">
                <span class="works-item-title">{{ item.title }}</span>
                <span v-if="item.is_featured" class="badge-featured">featured</span>
              </div>
              <p class="works-item-desc">{{ item.description }}</p>
              <a
                v-if="item.link"
                :href="item.link"
                target="_blank"
                class="project-link"
              >
                Kunjungi Link &rarr;
              </a>
            </div>
          </div>
          <div v-else>
            <p class="empty-search">
              Tidak ada project yang cocok dengan "{{ worksSearchQuery }}".
            </p>
          </div>
        </div>
      </div>

      <!-- Jendela 4: me.jpg (Sliding Photo Mode Sesuai Sketsa) -->
      <!-- Jendela 4: me.jpg (Carousel Sesuai Sketsa) -->
      <div
        v-show="windows.photo.isOpen"
        class="window photo-window"
        :style="{
          top: windows.photo.top + 'px',
          left: windows.photo.left + 'px',
          zIndex: windows.photo.zIndex,
          width: '280px'
        }"
        @mousedown="bringToFront('photo')"
      >
        <div class="window-header" @mousedown="startDrag('photo', $event)">
          <span>me.jpg</span>
          <button class="close-btn" @click.stop="closeWindow('photo')">✕</button>
        </div>
        <div class="window-content photo-slider-body">
          <!-- Frame Layar Foto -->
          <!-- Frame Layar Foto -->
          <div class="photo-display-container">
            <img
              v-if="photoList.length > 0"
              :src="getFullPhotoUrl(photoList[currentPhotoIndex])"
              alt="me.jpg"
              class="slider-image"
            />
            <div v-else class="empty-photo">
              <p>Belum ada foto me.jpg.</p>
              <small>Unggah via admin panel.</small>
            </div>

            <!-- Tombol Panah Navigasi Slider (Kiri & Kanan) -->
            <button
              v-if="photoList.length > 1"
              class="nav-arrow left-arrow"
              @click.stop="prevPhoto"
            >
              ‹
            </button>
            <button
              v-if="photoList.length > 1"
              class="nav-arrow right-arrow"
              @click.stop="nextPhoto"
            >
              ›
            </button>

            <!-- Indikator Dots Melayang di Dalam Foto Sesuai Sketsa -->
            <div class="slider-dots">
              <template v-if="photoList.length > 1">
                <button
                  v-for="(_, idx) in photoList"
                  :key="idx"
                  class="dot-btn"
                  :class="{ active: currentPhotoIndex === idx }"
                  @click.stop="setPhotoIndex(idx)"
                ></button>
              </template>
              <template v-else>
                <span class="dot-btn active"></span>
                <span class="dot-btn"></span>
                <span class="dot-btn"></span>
              </template>
            </div>
          </div>
        </div>
      </div>

      <!-- Jendela 5: Guestbook & Testimonials -->
      <div
        v-show="windows.testimonials.isOpen"
        class="window"
        :style="{
          top: windows.testimonials.top + 'px',
          left: windows.testimonials.left + 'px',
          zIndex: windows.testimonials.zIndex,
          width: '440px'
        }"
        @mousedown="bringToFront('testimonials')"
      >
        <div class="window-header" @mousedown="startDrag('testimonials', $event)">
          <span>Guestbook & Testimonials ({{ testimonials.length }})</span>
          <button class="close-btn" @click.stop="closeWindow('testimonials')">✕</button>
        </div>
        <div class="window-content testimonials-scroll">
          <!-- Daftar Ulasan Terverifikasi -->
          <div class="testimonials-list">
            <div v-if="isLoadingTestimonials">
              <p>Memuat ulasan...</p>
            </div>
            <div v-else-if="testimonials.length === 0">
              <p class="empty-search">Belum ada ulasan yang ditampilkan.</p>
            </div>
            <div
              v-for="item in testimonials"
              :key="item.id"
              class="works-item"
            >
              <div class="works-item-header">
                <span class="works-item-title">{{ item.author_name }}</span>
                <span class="testimonial-stars">{{ '★'.repeat(item.rating) }}{{ '☆'.repeat(5 - item.rating) }}</span>
              </div>
              <div v-if="item.role_company" class="testimonial-role">
                {{ item.role_company }}
              </div>
              <p class="works-item-desc">{{ item.message }}</p>
            </div>
          </div>

          <!-- Form Kirim Ulasan Baru -->
          <form class="testimonial-form" @submit.prevent="submitTestimonial">
            <div class="testimonial-form-title">&gt; tulis ulasan baru</div>

            <div v-if="testimonialSuccess" class="testimonial-alert-success">
              {{ testimonialSuccess }}
            </div>
            <div v-if="testimonialGeneralError" class="testimonial-alert-error">
              {{ testimonialGeneralError }}
            </div>

            <div class="testimonial-field">
              <input
                v-model="testimonialForm.author_name"
                type="text"
                placeholder="Nama lengkap *"
                maxlength="100"
                class="testimonial-input"
                required
              />
              <span v-if="testimonialErrors.author_name" class="field-error">
                {{ testimonialErrors.author_name[0] }}
              </span>
            </div>

            <div class="testimonial-field">
              <input
                v-model="testimonialForm.author_email"
                type="email"
                placeholder="Email (maks. 2 ulasan) *"
                maxlength="150"
                class="testimonial-input"
                required
              />
              <span v-if="testimonialErrors.author_email" class="field-error">
                {{ testimonialErrors.author_email[0] }}
              </span>
            </div>

            <div class="testimonial-field-row">
              <input
                v-model="testimonialForm.role_company"
                type="text"
                placeholder="Peran / Perusahaan (opsional)"
                maxlength="100"
                class="testimonial-input"
              />
              <select v-model="testimonialForm.rating" class="testimonial-select">
                <option :value="5">5 ★</option>
                <option :value="4">4 ★</option>
                <option :value="3">3 ★</option>
                <option :value="2">2 ★</option>
                <option :value="1">1 ★</option>
              </select>
            </div>

            <div class="testimonial-field">
              <textarea
                v-model="testimonialForm.message"
                rows="3"
                placeholder="Tulis ulasan minimal 20 karakter (tanpa tautan/URL)..."
                class="testimonial-textarea"
                required
              ></textarea>
              <span v-if="testimonialErrors.message" class="field-error">
                {{ testimonialErrors.message[0] }}
              </span>
            </div>

            <button
              type="submit"
              class="testimonial-submit-btn"
              :disabled="isSubmittingTestimonial"
            >
              {{ isSubmittingTestimonial ? 'Mengirim...' : 'Kirim Ulasan' }}
            </button>
          </form>
        </div>
      </div>
    </main>
  </div>
</template>

<style scoped>
* {
  box-sizing: border-box;
  font-family: 'Courier New', Courier, monospace;
}

.os-container {
  background-color: #ffffff;
  color: #eaeaea;
  height: 100vh;
  width: 100vw;
  overflow: hidden;
  user-select: none;
}

header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  padding: 8px 16px;
  border-bottom: 1px solid #333;
  background: #141414;
  color: #eaeaea;
  font-size: 13px;
  height: 40px;
}

.nav-links span {
  margin: 0 10px;
  cursor: pointer;
}

.nav-links span:hover {
  text-decoration: underline;
}

.desktop {
  position: relative;
  width: 100vw;
  height: calc(100vh - 40px);
  background-color: #ffffff;
}

.desktop-icons {
  position: absolute;
  top: 20px;
  left: 20px;
  display: flex;
  flex-direction: column;
  gap: 12px;
}

.icon-btn {
  background: none;
  border: none;
  color: #111111;
  font-size: 13px;
  font-weight: bold;
  cursor: pointer;
  text-align: left;
}

.icon-btn:hover {
  text-decoration: underline;
}

.window {
  position: absolute;
  background: #121212;
  border: 1px solid #444;
  border-radius: 4px;
  min-width: 260px;
  box-shadow: 0 10px 30px rgba(0, 0, 0, 0.35);
}

.window-header {
  background: #1c1c1c;
  padding: 6px 10px;
  display: flex;
  justify-content: space-between;
  align-items: center;
  cursor: grab;
  border-bottom: 1px solid #333;
  font-size: 12px;
  color: #ffffff;
}

.window-header:active {
  cursor: grabbing;
}

.close-btn {
  background: transparent;
  border: 1px solid #555;
  color: #aaa;
  border-radius: 50%;
  width: 16px;
  height: 16px;
  line-height: 14px;
  font-size: 10px;
  cursor: pointer;
}

.close-btn:hover {
  background: #e81123;
  color: #fff;
  border-color: #e81123;
}

.window-content {
  padding: 14px;
  font-size: 13px;
  line-height: 1.5;
  color: #ccc;
}

/* Pencarian di Works */
.works-search-wrap {
  margin-bottom: 12px;
  border-bottom: 1px solid #333;
  padding-bottom: 6px;
}

.works-search-input {
  width: 100%;
  background: transparent;
  border: none;
  outline: none;
  color: #64b5f6;
  font-family: 'Courier New', Courier, monospace;
  font-size: 12px;
}

.works-search-input::placeholder {
  color: #666;
}

.empty-search {
  color: #777;
  font-size: 12px;
  margin-top: 8px;
}

/* Photo Window & Slider Sesuai Sketsa */
.photo-window {
  border: 1px solid #333;
  background-color: #0d0d0d;
}

.photo-slider-body {
  padding: 12px;
  background-color: #0d0d0d;
}

/* Bingkai Area Tampilan Foto */
.photo-display-container {
  position: relative;
  width: 100%;
  height: 300px;
  background-color: #d1d5db;
  border-radius: 2px;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

.slider-image {
  width: 100%;
  height: 100%;
  object-fit: cover;
  display: block;
}

.empty-photo {
  text-align: center;
  color: #333;
  font-size: 12px;
  padding: 10px;
}

/* Tombol Panah Slider */
.nav-arrow {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(0, 0, 0, 0.45);
  color: #fff;
  border: none;
  font-size: 22px;
  width: 28px;
  height: 28px;
  display: flex;
  align-items: center;
  justify-content: center;
  cursor: pointer;
  border-radius: 50%;
  transition: background 0.2s;
}

.nav-arrow:hover {
  background: rgba(0, 0, 0, 0.8);
}

.left-arrow {
  left: 6px;
}

.right-arrow {
  right: 6px;
}

/* Dots Indikator Sesuai Gambar Sketsa */
.slider-dots {
  position: absolute;
  bottom: 12px;
  left: 50%;
  transform: translateX(-50%);
  display: flex;
  gap: 8px;
  justify-content: center;
  align-items: center;
  z-index: 5;
}

/* Bulatan Titik Sesuai Gambar Sketsa */
.dot-btn {
  width: 10px;
  height: 10px;
  border-radius: 50%;
  border: none;
  background-color: rgba(255, 255, 255, 0.4);
  cursor: pointer;
  padding: 0;
  display: inline-block;
  transition: all 0.2s ease;
  box-shadow: 0 1px 3px rgba(0, 0, 0, 0.35);
}

.dot-btn:hover {
  background-color: rgba(255, 255, 255, 0.8);
}

/* Titik yang Aktif */
.dot-btn.active {
  background-color: #ffffff;
  transform: scale(1.15);
}

.project-link {
  display: inline-block;
  margin-top: 8px;
  color: #64b5f6;
  text-decoration: none;
  font-size: 12px;
}

.project-link:hover {
  text-decoration: underline;
}

.works-scroll {
  max-height: 280px;
  overflow-y: auto;
}

.works-scroll::-webkit-scrollbar {
  width: 5px;
}

.works-scroll::-webkit-scrollbar-thumb {
  background: #333;
  border-radius: 2px;
}

.works-item {
  border-bottom: 1px dashed #333;
  padding: 10px 0;
}

.works-item:first-child {
  padding-top: 0;
}

.works-item:last-child {
  border-bottom: none;
  padding-bottom: 0;
}

.works-item-header {
  display: flex;
  justify-content: space-between;
  align-items: center;
  margin-bottom: 4px;
}

.works-item-title {
  font-weight: bold;
  color: #ffffff;
}

.works-item-desc {
  font-size: 12px;
  color: #aaaaaa;
  margin: 0;
}

.badge-featured {
  background: #ffffff;
  color: #121212;
  font-size: 9px;
  padding: 1px 4px;
  font-weight: bold;
  border-radius: 2px;
}

.testimonials-scroll {
  max-height: 400px;
  overflow-y: auto;
  user-select: text;
}

.testimonials-scroll::-webkit-scrollbar {
  width: 5px;
}

.testimonials-scroll::-webkit-scrollbar-thumb {
  background: #333;
  border-radius: 2px;
}

.testimonials-list {
  margin-bottom: 14px;
}

.testimonial-stars {
  color: #ffd54f;
  font-size: 12px;
  letter-spacing: 1px;
}

.testimonial-role {
  font-size: 11px;
  color: #888888;
  margin-bottom: 4px;
}

.testimonial-form {
  border-top: 1px solid #333;
  padding-top: 12px;
  display: flex;
  flex-direction: column;
  gap: 8px;
}

.testimonial-form-title {
  color: #ffffff;
  font-size: 12px;
  font-weight: bold;
}

.testimonial-field {
  display: flex;
  flex-direction: column;
  gap: 3px;
}

.testimonial-field-row {
  display: flex;
  gap: 8px;
}

.testimonial-input,
.testimonial-select,
.testimonial-textarea {
  background: #1a1a1a;
  border: 1px solid #333;
  color: #eaeaea;
  padding: 6px 8px;
  font-size: 12px;
  border-radius: 2px;
  width: 100%;
}

.testimonial-select {
  width: 80px;
  flex-shrink: 0;
}

.testimonial-input:focus,
.testimonial-select:focus,
.testimonial-textarea:focus {
  outline: none;
  border-color: #64b5f6;
}

.testimonial-submit-btn {
  background: #eaeaea;
  color: #121212;
  border: none;
  padding: 7px 12px;
  font-size: 12px;
  font-weight: bold;
  cursor: pointer;
  border-radius: 2px;
}

.testimonial-submit-btn:disabled {
  opacity: 0.6;
  cursor: not-allowed;
}

.testimonial-alert-success {
  background: #1b3b24;
  border: 1px solid #2e7d32;
  color: #a5d6a7;
  padding: 6px 8px;
  font-size: 11px;
}

.testimonial-alert-error {
  background: #3b1b1b;
  border: 1px solid #c62828;
  color: #ef9a9a;
  padding: 6px 8px;
  font-size: 11px;
}

.field-error {
  color: #ef9a9a;
  font-size: 11px;
}
</style>