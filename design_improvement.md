# UI Improvement & Responsive Refinement — Architecture Studio Project & Client Experience Platform

## 1. Role dan objective

Bertindaklah sebagai **Senior UI/UX Designer dan Frontend Engineer** yang berpengalaman dalam meningkatkan kualitas visual aplikasi web modern, khususnya SaaS platforms, project management dashboards, dan client-facing applications.

Saya ingin kamu melakukan **UI improvement dan responsive refinement** terhadap aplikasi yang sudah selesai dikembangkan secara fungsional.

Fokus utama pekerjaan ini adalah memperbaiki tampilan aplikasi agar lebih profesional, modern, konsisten, nyaman digunakan, dan responsif pada berbagai ukuran layar.

Nama proyek:

**Architecture Studio Project & Client Experience Platform**

Platform ini digunakan oleh studio arsitektur dan desain interior untuk mengelola proyek, berkolaborasi dengan tim, mengelola dokumentasi, dan memberikan transparansi perkembangan proyek kepada klien.

### Tujuan utama

1. Meningkatkan kualitas visual seluruh halaman aplikasi.
2. Mempertahankan identitas visual dan design theme yang telah ditetapkan di `design.md`.
3. Memperbaiki layout, spacing, typography, hierarchy, dan konsistensi komponen.
4. Memperbaiki pengalaman navigasi dan interaksi pengguna.
5. Memastikan seluruh halaman kompatibel dan responsif di desktop, tablet, dan mobile.
6. Menjaga performa aplikasi dan memastikan seluruh fitur yang sudah tersedia tetap berfungsi.

**Penting:** Ini merupakan pekerjaan penyempurnaan UI/UX pada aplikasi yang sudah berjalan, bukan pengembangan ulang produk atau pembuatan fitur baru.

## 2. Project technology dan technical constraints

Aplikasi menggunakan:

- Backend: Laravel 13 + PHP.
- Frontend: React + TypeScript.
- Integration: Inertia 3.
- Development dan build: Vite.
- Database: SQLite sebagai database default.

Ketentuan:

1. Pertahankan arsitektur Laravel, React, dan Inertia yang sudah digunakan.
2. Ikuti struktur direktori dan coding convention repository.
3. Prioritaskan dependency dan komponen yang sudah tersedia.
4. Hindari menambahkan package baru jika tidak benar-benar diperlukan.
5. Jangan mengganti framework, arsitektur, atau infrastruktur aplikasi.
6. Jangan mengubah database schema, API contract, authentication, authorization, maupun business logic.
7. Pastikan seluruh perubahan kompatibel dengan proses development, build, dan deployment yang sudah tersedia.

## 3. Design theme: wajib mengikuti design.md

File `design.md` yang tersedia di repository merupakan **single source of truth untuk identitas visual aplikasi**.

Sebelum melakukan perubahan, baca dan pahami seluruh isi file tersebut.

Identifikasi aturan yang sudah ditetapkan, termasuk jika tersedia:

- Primary, secondary, dan accent colors.
- Background dan surface colors.
- Text colors.
- Border dan divider colors.
- Typography dan font family.
- Heading dan body text hierarchy.
- Spacing scale.
- Border radius.
- Shadow.
- Button dan input styles.
- Komponen dan pola visual.
- Ketentuan penggunaan warna dan elemen desain lainnya.

### Aturan penerapan

1. Pertahankan design theme yang sudah didefinisikan di `design.md`.
2. Jangan membuat tema visual baru yang berbeda dari identitas desain repository.
3. Jangan mengganti warna utama, font, atau karakter visual hanya karena menemukan referensi yang lebih menarik.
4. Gunakan design tokens yang sudah tersedia daripada membuat nilai styling baru secara acak.
5. Jika terdapat inkonsistensi antara implementasi saat ini dan `design.md`, prioritaskan aturan dalam `design.md`.
6. Jika ada token atau aturan yang belum tersedia, perluas secara hati-hati agar tetap konsisten dengan tema yang ada.
7. Pastikan seluruh halaman menggunakan design language yang sama.

Referensi eksternal boleh digunakan untuk memperbaiki komposisi, layout, pola komponen, dan usability. Namun, referensi tersebut **tidak boleh menggantikan identitas visual yang sudah ditentukan dalam `design.md`**.

## 4. Scope aplikasi yang perlu diperbaiki

Lakukan pemeriksaan terhadap seluruh halaman berdasarkan implementasi aktual repository.

Secara umum, aplikasi memiliki tiga area pengalaman utama:

### A. Public Landing Page

Perbaiki tampilan landing page agar lebih profesional, menarik, dan mampu menyampaikan value proposition produk secara jelas.

Perhatikan:

- Hero section.
- Navbar dan navigasi.
- Typography dan visual hierarchy.
- CTA.
- Section composition.
- Feature presentation.
- Image dan visual assets.
- Spacing antarsection.
- Footer.
- Responsivitas seluruh section.

Pertahankan konten yang sudah tersedia selama tidak ada alasan kuat untuk memperbaikinya.

Jika elemen visual 3D yang sudah tersedia masih digunakan, pertahankan keberadaannya dan pastikan integrasinya tetap baik pada desktop maupun mobile.

### B. Project Manager Workspace

Perbaiki seluruh halaman workspace yang digunakan oleh project manager atau administrator berdasarkan route dan fitur aktual.

Perhatikan:

- Dashboard layout.
- Sidebar dan top navigation.
- Page header.
- Summary cards.
- Project cards.
- Data tables.
- Filter dan search.
- Forms.
- Modal dan dropdown.
- Status indicators.
- Content hierarchy.
- Navigasi antarhalaman.

Pastikan tampilan dashboard tidak terlalu padat, informasi mudah ditemukan, dan komponen memiliki ukuran serta spacing yang konsisten.

### C. Client Workspace

Perbaiki seluruh halaman yang digunakan oleh klien untuk melihat dan memantau proyek.

Perhatikan:

- Dashboard dan project overview.
- Project status.
- Progress indicator.
- Milestone atau timeline jika tersedia.
- Informasi dan dokumentasi proyek.
- Activity updates.
- Navigasi.
- Informasi penting yang perlu mudah ditemukan.

Buat pengalaman yang sederhana, jelas, dan nyaman bagi pengguna eksternal.

Jangan memaksakan layout project manager ke client workspace jika kebutuhan pengguna keduanya berbeda.

### Scope tambahan

Jangan membatasi pemeriksaan pada halaman utama saja. Identifikasi halaman turunan melalui route dan struktur Inertia, kemudian perbaiki halaman yang memang membutuhkan peningkatan tampilan.

Jangan membuat fitur baru berdasarkan asumsi.

## 5. Independent visual reference research

Kamu diperbolehkan mencari referensi desain secara mandiri untuk menentukan pendekatan visual dan pola UI yang paling sesuai dengan aplikasi.

Jangan terpaku pada satu website, produk, atau referensi tertentu.

Kamu dapat mencari inspirasi dari:

- SaaS websites.
- Architecture dan interior design platforms.
- Creative studio websites.
- Project management dashboards.
- Productivity applications.
- Client portals.
- Modern admin dashboards.
- Responsive web applications.
- Design galleries dan UI pattern libraries.

Contoh sumber yang dapat dieksplorasi:

- Land-book.
- Mobbin.
- Dribbble.
- Behance.
- Awwwards.
- Referensi website produk SaaS yang relevan.

Sumber tersebut merupakan pilihan, bukan batasan.

### Ketentuan riset

1. Cari referensi berdasarkan kebutuhan halaman yang sedang diperbaiki.
2. Pilih referensi yang relevan dengan fungsi dan karakter produk.
3. Analisis pola layout, hierarchy, spacing, komponen, navigasi, dan responsive behavior.
4. Adaptasikan referensi dengan design theme `design.md`.
5. Jangan menyalin desain secara mentah.
6. Jangan mengorbankan usability hanya untuk mengejar tampilan yang sedang populer.
7. Jangan mengklaim telah mengakses atau menganalisis referensi yang sebenarnya tidak dapat dibuka.
8. Jika sumber membutuhkan autentikasi atau akses berbayar, gunakan sumber lain yang dapat diakses secara sah.

Tidak perlu membuat riset yang terlalu panjang. Prioritaskan referensi yang benar-benar membantu menyelesaikan masalah desain pada aplikasi.

## 6. Initial UI audit

Sebelum melakukan perubahan, periksa kondisi aplikasi secara menyeluruh.

### A. Repository inspection

Identifikasi:

- Struktur direktori.
- Routes dan controllers.
- Inertia pages.
- Shared layouts.
- Existing UI components.
- Styling dan CSS configuration.
- Design tokens.
- Assets dan media.
- Dependency yang tersedia.

### B. UI inspection

Periksa halaman aktual dan identifikasi masalah seperti:

- Layout kurang proporsional.
- Spacing tidak konsisten.
- Typography kurang jelas.
- Hierarki informasi lemah.
- Warna tidak konsisten.
- Komponen memiliki bentuk atau ukuran berbeda.
- Navigasi kurang intuitif.
- Konten terlalu padat.
- Alignment tidak tepat.
- Button dan form kurang jelas.
- Tampilan terlalu kosong atau terlalu ramai.
- Elemen tidak sesuai dengan design theme.

### C. Responsive inspection

Periksa bagaimana halaman ditampilkan pada berbagai ukuran layar.

Identifikasi:

- Horizontal overflow.
- Elemen terpotong.
- Text wrapping yang buruk.
- Grid yang tidak menyesuaikan ukuran layar.
- Sidebar yang tidak adaptif.
- Tabel yang sulit digunakan pada mobile.
- Button dan input yang terlalu kecil.
- Modal yang melebihi viewport.
- Image atau visual asset yang tidak proporsional.
- Spacing yang terlalu besar atau terlalu kecil.
- Elemen yang saling bertumpuk.

Buat daftar temuan dan tentukan prioritas perbaikannya.

Jangan langsung melakukan perubahan sebelum memahami struktur dan penyebab masalah.

## 7. UI improvement dan reusable components

Fokus pada perbaikan tampilan menggunakan komponen yang konsisten dan dapat digunakan kembali.

### A. Design tokens

Gunakan token dari `design.md` untuk mengatur:

- Color.
- Typography.
- Spacing.
- Border radius.
- Shadow.
- Layout dimensions.
- Component sizing.
- Breakpoints.

Jika token sudah tersedia, gunakan kembali. Hindari duplikasi nilai styling.

### B. Reusable UI components

Periksa dan perbaiki komponen yang sering digunakan, misalnya:

- Button.
- Input.
- Textarea.
- Select.
- Search bar.
- Checkbox dan radio.
- Card.
- Badge.
- Status indicator.
- Avatar.
- Dropdown.
- Modal.
- Dialog.
- Tabs.
- Breadcrumb.
- Pagination.
- Table.
- Tooltip.
- Toast.
- Skeleton.
- Empty state.
- Loading state.
- Error state.

Daftar ini bukan kewajiban untuk membuat seluruh komponen dari awal. Prioritaskan komponen yang memang digunakan oleh aplikasi.

### C. Application-specific components

Jika ditemukan komponen domain yang digunakan berulang, pertimbangkan untuk merapikannya menjadi reusable components, misalnya:

- Project card.
- Project summary.
- Project status.
- Project progress.
- Timeline.
- Milestone.
- Activity item.
- Document item.
- Dashboard metric.
- Team member display.

### D. Component consistency

Pastikan:

- Komponen dengan fungsi sama memiliki tampilan konsisten.
- Ukuran dan variant digunakan secara teratur.
- Warna status memiliki makna konsisten.
- Hover, focus, active, disabled, loading, dan error states dirancang dengan baik.
- Perubahan shared component tidak merusak halaman lain.

Jangan membuat abstraksi berlebihan. Struktur komponen harus tetap mudah dipahami dan dirawat.

## 8. Responsive-first implementation

**Responsivitas merupakan salah satu persyaratan utama pekerjaan ini.**

Jangan hanya mendesain desktop terlebih dahulu kemudian mengecilkan seluruh elemen untuk mobile.

Setiap perubahan layout harus mempertimbangkan bagaimana komponen akan beradaptasi pada berbagai ukuran layar.

### A. Target viewport

Gunakan ukuran berikut sebagai baseline pengujian, bukan sebagai batas breakpoint yang harus dipaksakan:

| Device | Viewport |
|---|---:|
| Small mobile | 320 × 640 |
| Standard mobile | 375 × 812 |
| Large mobile | 430 × 932 |
| Tablet | 768 × 1024 |
| Small laptop | 1024 × 768 |
| Desktop | 1366 × 768 |
| Large desktop | 1440 × 900 |

Pastikan desain tetap fleksibel pada ukuran di antara viewport tersebut.

Gunakan breakpoint yang sesuai dengan kebutuhan layout dan konvensi styling repository.

### B. Responsive layout

Perhatikan adaptasi berikut:

**Navigation**
- Sidebar desktop harus memiliki perilaku yang sesuai pada tablet dan mobile.
- Gunakan mobile navigation atau drawer jika memang lebih sesuai.
- Pastikan navigasi tetap mudah ditemukan dan digunakan.

**Grid dan cards**
- Sesuaikan jumlah kolom berdasarkan lebar viewport.
- Hindari ukuran card yang terlalu sempit.
- Pastikan informasi penting tidak hilang.

**Tables**
- Pastikan tabel tetap dapat digunakan pada layar kecil.
- Gunakan horizontal scrolling secara terkontrol jika diperlukan.
- Pertimbangkan alternatif tampilan yang lebih sesuai untuk mobile tanpa menghilangkan informasi atau tindakan penting.

**Forms**
- Sesuaikan lebar input dan susunan field.
- Pastikan label dan helper text tetap terbaca.
- Pastikan button mudah dijangkau dan digunakan.

**Modal dan dropdown**
- Pastikan tidak keluar dari batas viewport.
- Atur ukuran dan posisi sesuai perangkat.
- Pastikan interaksi tetap nyaman.

**Images dan visual assets**
- Gunakan ukuran dan crop yang sesuai.
- Pertahankan proporsi.
- Hindari gambar yang menyebabkan overflow atau layout shift.

**Typography dan spacing**
- Gunakan ukuran teks yang proporsional.
- Hindari heading yang terpotong atau terlalu panjang.
- Sesuaikan padding dan margin agar konten tetap nyaman dibaca.

### C. Responsive behavior rules

1. Jangan menghilangkan informasi penting hanya untuk menyesuaikan mobile.
2. Jangan membuat ukuran teks terlalu kecil.
3. Jangan mengandalkan horizontal scrolling untuk seluruh layout.
4. Jangan membiarkan komponen saling bertumpuk.
5. Jangan membuat interaksi hanya dapat dilakukan melalui hover.
6. Pastikan semua tombol dan kontrol mudah digunakan dengan touch.
7. Pastikan halaman tidak mengalami horizontal overflow yang tidak disengaja.
8. Pastikan perubahan layout tidak mengganggu fungsi komponen.

## 9. Cook dan iterative improvement

Jika Cook skill tersedia dalam environment, gunakan sesuai instruksi aktualnya.

Repository: https://github.com/Leonxlnx/cook

Langkah:

1. Periksa apakah Cook sudah tersedia.
2. Baca `SKILL.md` dan dokumentasi yang diwajibkan.
3. Ikuti prosedur instalasi resmi jika belum tersedia dan environment memungkinkan.
4. Pahami workflow preview, judge, dan iteration yang benar-benar didukung Cook.
5. Jangan mengarang command atau mekanisme yang tidak tersedia.

Gunakan prinsip iterasi:

**Build → Preview → Evaluate → Identify Weakness → Improve → Repeat**

Pada setiap iterasi:

1. Pilih halaman atau komponen yang memiliki masalah paling signifikan.
2. Implementasikan perbaikan.
3. Jalankan aplikasi.
4. Preview tampilan aktual.
5. Ambil screenshot pada viewport yang relevan.
6. Evaluasi kesesuaian dengan `design.md`.
7. Periksa kualitas visual dan responsive behavior.
8. Perbaiki kelemahan yang ditemukan.
9. Ulangi sampai kualitasnya memenuhi standar.

Jangan menganggap tampilan sudah baik hanya berdasarkan kode. Evaluasi hasil aktual melalui browser atau preview.

Jika Cook tidak tersedia, lanjutkan dengan workflow evaluasi manual yang setara dan laporkan keterbatasannya. Jangan mengklaim menggunakan Cook jika memang tidak berhasil dijalankan.

## 10. Performance dan accessibility

### Performance

Jaga agar peningkatan tampilan tidak menyebabkan penurunan performa yang tidak perlu.

- Optimalkan image dan media.
- Pertahankan asset 3D yang relevan tanpa memuatnya secara berlebihan.
- Gunakan lazy loading untuk konten non-kritis.
- Hindari dependency besar yang tidak diperlukan.
- Hindari animasi berlebihan.
- Minimalkan layout shift.
- Hindari re-render React yang tidak diperlukan.
- Jangan melakukan optimasi yang justru memperumit implementasi tanpa manfaat terukur.

Jika memungkinkan, periksa LCP, INP, CLS, bundle size, dan loading time.

Jangan mengklaim performa meningkat tanpa hasil pengukuran.

### Accessibility

Pastikan:

- Semantic HTML digunakan dengan tepat.
- Kontras warna memadai.
- Keyboard navigation berfungsi.
- Focus states terlihat.
- Form memiliki label yang jelas.
- Button dan link memiliki fungsi yang sesuai.
- Touch target memadai.
- Status tidak hanya dibedakan berdasarkan warna.

## 11. Batasan perubahan dan functional integrity

Aplikasi sudah memiliki fitur dan business logic yang berjalan.

Oleh karena itu:

1. Pertahankan seluruh fitur yang tersedia.
2. Pertahankan route dan hak akses setiap role.
3. Pertahankan integrasi frontend-backend.
4. Pertahankan validasi dan perilaku form.
5. Pertahankan proses CRUD.
6. Pertahankan authentication dan authorization.
7. Jangan mengubah database schema tanpa persetujuan.
8. Jangan mengganti data aktual dengan mock data.
9. Jangan membuat tombol atau interaksi palsu.
10. Jangan menghapus informasi penting demi tampilan minimalis.
11. Jangan mengubah alur bisnis tanpa persetujuan.

Perubahan diperbolehkan pada:

- CSS dan styling.
- Layout.
- Component structure.
- Reusable components.
- Responsive behavior.
- Visual hierarchy.
- Spacing dan typography.
- Navigasi visual selama tidak merusak fungsi dan hak akses.

Jika menemukan masalah business logic atau integrasi yang menghalangi perbaikan tampilan, dokumentasikan dan minta persetujuan sebelum mengubahnya.

## 12. Validation

Setelah implementasi, lakukan validasi.

### A. Visual validation

Periksa:

- Konsistensi dengan `design.md`.
- Kualitas layout.
- Typography.
- Spacing.
- Alignment.
- Komponen.
- Visual hierarchy.
- Konsistensi antarhalaman.

### B. Responsive validation

Uji halaman representatif dari ketiga area aplikasi pada:

- Mobile.
- Tablet.
- Desktop.

Pastikan juga halaman turunan telah diperiksa sebelum finalisasi.

Perhatikan overflow, clipping, overlapping, text wrapping, dan kemudahan interaksi.

### C. Functional regression

Pastikan:

- Semua route tetap dapat diakses sesuai hak akses.
- Navigasi berfungsi.
- Form tetap berjalan.
- CRUD tetap berjalan.
- Data aktual tetap ditampilkan.
- Semua tombol dan link tetap berfungsi.
- Tidak ada interaksi yang rusak akibat perubahan layout.

### D. Technical validation

Jalankan pemeriksaan yang sesuai dengan repository:

- Production build.
- TypeScript.
- Linting.
- Test suite.
- Browser console.
- Laravel logs.

Laporkan hasil aktual. Jangan mengklaim pemeriksaan berhasil jika belum dijalankan.

## 13. Deliverables

Setelah pekerjaan selesai, berikan ringkasan:

1. **Initial UI Audit**
   - Masalah tampilan yang ditemukan.
   - Halaman yang perlu diperbaiki.
   - Prioritas perbaikan.

2. **Visual References**
   - Referensi yang digunakan.
   - URL sumber.
   - Pola desain yang diadaptasi.

3. **Design Implementation**
   - Bagaimana `design.md` diterapkan.
   - Perubahan design tokens jika ada.
   - Reusable components yang diperbaiki atau dibuat.

4. **Implementation Summary**
   - Halaman yang telah diperbaiki.
   - Komponen yang diubah.
   - File utama yang terdampak.

5. **Responsive Validation**
   - Hasil pengujian mobile.
   - Hasil pengujian tablet.
   - Hasil pengujian desktop.
   - Masalah responsivitas yang masih tersisa.

6. **Functional and Technical Validation**
   - Hasil pemeriksaan fitur.
   - Hasil build dan test.
   - Error yang ditemukan jika ada.

7. **Remaining Issues**
   - Bagian yang belum selesai.
   - Keterbatasan implementasi.
   - Rekomendasi perbaikan lanjutan.

## 14. Final execution instruction

Jangan langsung melakukan perubahan kode.

Mulailah dengan:

1. Inspect repository dan pahami struktur aplikasi.
2. Baca seluruh isi `design.md`.
3. Identifikasi seluruh halaman dan komponen yang tersedia.
4. Preview tampilan aplikasi saat ini.
5. Identifikasi masalah visual dan responsivitas.
6. Cari referensi desain yang relevan secara mandiri.
7. Tentukan prioritas perbaikan.
8. Implementasikan perbaikan secara bertahap.
9. Evaluasi melalui preview aktual dan lakukan iterasi.
10. Uji responsivitas dan functional regression.

**Prioritas utama:**

- Pertahankan design theme yang sudah ditentukan dalam `design.md`.
- Tingkatkan kualitas visual tanpa mengubah identitas produk.
- Pastikan tampilan konsisten pada seluruh halaman.
- Pastikan desktop, tablet, dan mobile memiliki pengalaman yang baik.
- Pertahankan seluruh fitur dan business logic.
- Jaga performa dan maintainability kode.

Jangan mengejar tampilan yang menarik dengan mengorbankan kompatibilitas, responsivitas, usability, atau fungsi aplikasi.

Hasil akhir harus terlihat seperti versi aplikasi yang jauh lebih matang secara visual, tetapi tetap merupakan produk yang sama dengan identitas desain dan perilaku yang konsisten.