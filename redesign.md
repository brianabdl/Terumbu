# UI/UX Redesign — Architecture Studio Project & Client Experience Platform

## 1. Peran dan tujuan

Bertindaklah sebagai **Senior UI/UX Designer, Product Designer, dan Frontend Design Engineer** yang berpengalaman dalam merancang SaaS platform, project management dashboard, dan client-facing web applications.

Saya ingin melakukan **comprehensive UI/UX redesign** terhadap aplikasi yang sudah selesai dikembangkan secara fungsional. Fokus pekerjaan ini adalah meningkatkan kualitas visual, usability, information architecture, konsistensi desain, responsivitas, dan performa aplikasi.

Nama proyek:

**Architecture Studio Project & Client Experience Platform**

Platform ini digunakan oleh studio arsitektur dan desain interior untuk mengelola proyek, berkolaborasi dengan tim, mengelola dokumentasi, dan memberikan transparansi perkembangan proyek kepada klien.

Penting: konteks dan fitur proyek mungkin telah mengalami beberapa penyesuaian dari dokumentasi atau pembahasan sebelumnya. Oleh karena itu, **jadikan implementasi kode, route, komponen, dan fitur yang benar-benar tersedia saat ini sebagai sumber kebenaran utama**. Jangan mengasumsikan fitur berdasarkan deskripsi lama.

Tujuan akhirnya adalah menghasilkan aplikasi dengan kualitas desain profesional, modern, premium, intuitif, dan layak digunakan sebagai produk SaaS komersial.

## 2. Teknologi dan batasan teknis

Aplikasi menggunakan teknologi berikut:

- Backend: Laravel 13 + PHP.
- Frontend: React + TypeScript.
- Integration: Inertia 3.
- Development dan build: Vite.
- Database: SQLite sebagai database default.

Seluruh perubahan harus kompatibel dengan arsitektur dan teknologi yang sudah digunakan.

Ketentuan teknis:

1. Pertahankan Laravel sebagai backend utama dan Inertia sebagai penghubung backend dengan React.
2. Gunakan JavaScript/TypeScript dan React sesuai pola implementasi repository saat ini.
3. Jangan memperkenalkan framework, library, atau dependency baru tanpa alasan yang jelas.
4. Prioritaskan pemanfaatan komponen, utility, dan dependency yang sudah tersedia.
5. Jangan mengganti arsitektur aplikasi hanya untuk mempermudah implementasi desain.
6. Jangan mengubah database schema, API contract, authentication, authorization, atau business logic kecuali memang diperlukan dan telah mendapat persetujuan.
7. Pastikan semua perubahan tetap kompatibel dengan proses build dan deployment yang sudah ada.

## 3. Tiga pengalaman utama aplikasi

Aplikasi memiliki tiga pengalaman utama yang perlu diperhatikan secara menyeluruh.

### A. Landing Page

Landing page merupakan halaman publik yang memperkenalkan produk, menjelaskan value proposition, dan mengarahkan calon pengguna untuk menggunakan platform.

Kondisi dan arahan:

- Konten landing page yang sudah tersedia dinilai cukup baik dan harus dipertahankan.
- Saya telah menyediakan sebuah gambar referensi khusus untuk landing page.
- Gunakan gambar tersebut sebagai referensi utama untuk menentukan arah visual, komposisi, hierarki, dan karakter desain.
- Jangan menghilangkan atau mengubah substansi konten yang sudah ada tanpa alasan kuat.
- Hero section harus menggunakan **centered hero composition**.
- Elemen visual 3D yang sudah tersedia harus dipertahankan dan menjadi salah satu fokus utama pada hero.
- Eksplorasi penempatan elemen 3D di bagian tengah sebagai focal point, dengan headline, deskripsi, dan CTA disusun secara harmonis di sekitarnya.
- Hindari hero yang terlalu ramai, tidak seimbang, atau mengorbankan keterbacaan.
- Evaluasi ulang keseluruhan section, spacing, hierarchy, visual storytelling, dan transisi antarbagian.

Jangan hanya memperbaiki hero. Seluruh landing page harus memiliki komposisi yang konsisten dari bagian awal hingga footer.

### B. Project Manager Workspace

Ini adalah workspace utama bagi project manager atau administrator studio arsitektur.

Perhatikan kebutuhan pengguna yang mengelola pekerjaan dan proyek. Lakukan audit terhadap implementasi aktual untuk memahami:

- Informasi apa yang paling penting untuk ditampilkan.
- Aktivitas dan pekerjaan yang paling sering dilakukan.
- Navigasi dan pengelompokan fitur.
- Hierarki informasi pada dashboard.
- Alur kerja dari melihat proyek hingga melakukan tindakan.
- Pengelolaan data, status, dokumentasi, dan aktivitas proyek sesuai fitur yang benar-benar tersedia.

Dashboard harus terasa seperti produk SaaS profesional, bukan sekadar kumpulan kartu statistik dan tabel.

Utamakan:

- Information hierarchy yang jelas.
- Navigasi yang konsisten.
- Dashboard yang informatif tanpa terlalu padat.
- Data table yang mudah dibaca dan digunakan.
- Filter, pencarian, status, dan action yang mudah ditemukan.
- Konsistensi komponen antarhalaman.
- Visual feedback yang jelas untuk setiap interaksi.

### C. Client / Project Orderer Workspace

Workspace ini digunakan oleh klien atau pemesan proyek untuk memantau perkembangan proyek yang sedang mereka miliki.

Pengalaman ini harus dirancang dengan perspektif pengguna eksternal yang tidak selalu memahami proses internal studio arsitektur.

Utamakan:

- Status proyek yang mudah dipahami.
- Progress dan milestone yang jelas.
- Dokumentasi atau informasi proyek yang mudah diakses.
- Informasi aktivitas dan pembaruan proyek yang relevan.
- Navigasi sederhana dan tidak membingungkan.
- Visualisasi progres yang informatif.
- Tampilan yang memberikan rasa transparansi dan kepercayaan.

Jangan sekadar menggunakan dashboard project manager lalu menyembunyikan beberapa menu. Rancang pengalaman yang memang sesuai dengan kebutuhan dan karakteristik klien.

## 4. Design system yang sudah tersedia

Saya sudah menyediakan file `design.md` yang berisi aturan desain, termasuk warna, tipografi, dan ketentuan visual lainnya.

File tersebut merupakan acuan utama desain.

Tugasmu:

1. Temukan dan baca keseluruhan isi `design.md`.
2. Identifikasi seluruh design tokens yang telah ditetapkan.
3. Pahami aturan warna, typography, text hierarchy, spacing, dan komponen yang sudah didefinisikan.
4. Audit apakah implementasi saat ini sudah mengikuti aturan tersebut.
5. Gunakan design system yang tersedia sebagai fondasi seluruh redesign.
6. Jika ada kebutuhan untuk memperbaiki atau memperluas design system, lakukan secara konsisten dan dokumentasikan alasannya.

Jangan membuat design system baru yang tidak berkaitan dengan `design.md`.

Pastikan konsistensi antara landing page, project manager workspace, dan client workspace. Ketiganya boleh memiliki karakter pengalaman yang berbeda, tetapi tetap harus terasa sebagai satu produk.

## 5. Visual research: Land-book dan Mobbin

Sebelum melakukan redesign, lakukan riset referensi desain secara aktif.

Gunakan dua sumber utama berikut:

### A. Land-book

Website: https://land-book.com/

Gunakan Land-book untuk mencari referensi:

- Premium SaaS landing pages.
- Architecture dan interior design websites.
- Modern studio atau creative agency websites.
- Centered hero compositions.
- 3D visual integration dalam landing page.
- Modern typography dan editorial layouts.
- Section composition dan visual storytelling.

Fokus pada bagaimana referensi mengatur komposisi, bukan sekadar mengambil warna atau bentuk komponen.

### B. Mobbin

Website: https://mobbin.com/

Gunakan Mobbin untuk mencari referensi:

- SaaS dashboards.
- Project management applications.
- Workspace dan productivity applications.
- Client portal.
- Project detail pages.
- Progress tracking.
- Data tables dan management interfaces.
- Sidebar navigation dan application shell.
- Responsive dashboard patterns.

Fokus pada pola interaksi, information architecture, usability, dan konsistensi antarlayar.

### Ketentuan riset

- Cari beberapa referensi yang benar-benar relevan untuk setiap jenis halaman.
- Jangan memilih referensi hanya karena tampilannya menarik.
- Analisis alasan mengapa referensi tersebut cocok untuk kebutuhan produk ini.
- Catat pola desain yang dapat diadaptasi dan pola yang tidak cocok.
- Gunakan referensi sebagai inspirasi, bukan menyalin desain secara mentah.
- Jangan mengklaim telah melihat atau menganalisis halaman yang tidak berhasil diakses.
- Jika Mobbin membutuhkan autentikasi atau akses tertentu, jangan mencoba melewati pembatasan akses. Gunakan materi yang memang dapat diakses dan laporkan keterbatasannya.
- Sertakan nama produk atau halaman referensi beserta URL sumber yang dapat diverifikasi.

Hasil riset harus menghasilkan arah desain yang jelas sebelum implementasi dimulai.

## 6. Audit aplikasi sebelum redesign

Jangan langsung mengubah kode.

Mulailah dengan memahami implementasi aplikasi saat ini.

Lakukan audit terhadap:

### Struktur aplikasi

- Struktur direktori Laravel dan React.
- Route dan controller.
- Inertia page components.
- Shared layouts.
- Komponen UI yang digunakan bersama.
- Styling dan konfigurasi CSS.
- Asset dan media.
- Dependency yang sudah tersedia.

### Audit halaman

Identifikasi seluruh halaman yang termasuk dalam tiga pengalaman utama:

1. Public landing page.
2. Project manager workspace.
3. Client workspace.

Periksa halaman-halaman turunannya berdasarkan route dan implementasi aktual.

### Audit UI/UX

Evaluasi:

- Konsistensi visual.
- Typography dan hierarchy.
- Layout dan spacing.
- Navigasi.
- Penggunaan warna.
- Komponen berulang.
- Empty states.
- Loading states.
- Error states.
- Feedback interaksi.
- Form dan validasi visual.
- Responsivitas.
- Accessibility.

### Audit teknis dan performa

Evaluasi:

- Ukuran asset.
- Image optimization.
- Penggunaan font.
- Bundle JavaScript.
- Penggunaan dependency.
- Rendering dan re-render React.
- Efisiensi komponen.
- Potensi layout shift.
- Strategi loading konten.

Buat daftar temuan berdasarkan tingkat prioritas: critical, high, medium, dan low.

Jangan melakukan refactor besar sebelum memahami dampaknya terhadap fitur yang sudah berjalan.

## 7. Cook skill: discovery, installation, dan setup

Gunakan **Cook skill** sebagai workflow utama dalam proses redesign.

Repository Cook:

https://github.com/Leonxlnx/cook

Sebelum melakukan pekerjaan desain:

1. Periksa apakah Cook skill sudah tersedia di environment agent.
2. Jika belum tersedia, periksa instruksi instalasi dan dokumentasi resminya.
3. Jika memang belum terpasang dan environment memungkinkan instalasi, gunakan prosedur resmi yang didokumentasikan.

Command instalasi yang diharapkan:

`npx skills add leonxlnx/cook`

Jalankan hanya jika skill belum tersedia dan prosedur tersebut sesuai dengan dokumentasi serta environment.

4. Baca keseluruhan instruksi `SKILL.md` Cook yang telah terpasang.
5. Periksa file referensi tambahan yang diwajibkan oleh skill.
6. Pahami secara menyeluruh:
   - Workflow desain.
   - Design brief yang harus disiapkan.
   - Konfigurasi yang diperlukan.
   - Mekanisme build dan preview.
   - Mekanisme judge/reviewer.
   - Scoring atau evaluasi kualitas.
   - Iteration mechanism.
   - Progress dan iteration artifacts.
   - Stopping conditions.
7. Ikuti instruksi aktual Cook, bukan membuat workflow pengganti berdasarkan asumsi.

Jangan mengarang command, konfigurasi, mekanisme evaluasi, atau parameter Cook.

Jika instalasi gagal, laporkan kendala sebenarnya. Jangan berpura-pura Cook sedang digunakan jika skill belum berhasil diaktifkan.

## 8. Cook design brief dan visual direction

Sebelum implementasi, siapkan design brief berdasarkan hasil audit, `design.md`, dan riset visual.

Design brief harus menjelaskan:

- Identitas produk.
- Karakter visual yang ingin dicapai.
- Target pengguna setiap workspace.
- Tujuan masing-masing halaman.
- Prinsip visual dan usability.
- Design tokens.
- Pola layout.
- Komponen yang perlu dibuat atau diperbaiki.
- Referensi visual yang dipilih.
- Batasan teknis.
- Prioritas performa.
- Kriteria evaluasi desain.

Gunakan gambar referensi landing page sebagai sumber utama untuk menentukan arah visual landing page.

Analisis gambar tersebut untuk mengidentifikasi:

- Color palette.
- Background dan surface.
- Typography.
- Visual hierarchy.
- Spacing dan layout.
- Border dan corner radius.
- Bentuk komponen.
- Iconography.
- Elemen ilustrasi atau grafis.
- Mood dan visual personality.

Jangan sekadar menyalin gambar referensi. Adaptasikan karakter visualnya dengan kebutuhan produk.

Untuk project manager dan client workspace, gunakan hasil riset Mobbin sebagai referensi pola interaksi dan struktur aplikasi.

Ketiga pengalaman harus memiliki identitas visual yang koheren.

## 9. Reusable design system dan component architecture

Salah satu fokus utama redesign adalah membangun dan merapikan **reusable components**.

Jangan mendesain setiap halaman secara terpisah tanpa mempertimbangkan konsistensi komponen.

Bangun design system yang dapat digunakan kembali pada seluruh aplikasi.

### A. Design tokens

Identifikasi dan tetapkan token desain yang dibutuhkan berdasarkan `design.md`.

Minimal meliputi:

**Color tokens**
- Primary.
- Secondary.
- Accent.
- Background.
- Surface.
- Text primary.
- Text secondary.
- Border.
- Success.
- Warning.
- Error.
- Information.

**Typography**
- Display.
- Heading.
- Subheading.
- Body.
- Caption.
- Button text.
- Metadata.

**Other tokens**
- Spacing scale.
- Border radius.
- Border width.
- Shadow.
- Icon size.
- Component height.
- Layout width.
- Breakpoints.

Semua token harus memiliki penerapan yang konsisten.

Jangan mendefinisikan warna, spacing, atau radius secara acak pada setiap komponen jika token yang sesuai sudah tersedia.

### B. Reusable UI components

Identifikasi komponen yang muncul berulang dan buat implementasi reusable jika memang dibutuhkan.

Contoh komponen:

- Button.
- Input field.
- Textarea.
- Search bar.
- Select dan dropdown.
- Checkbox dan radio.
- Card.
- Badge dan status indicator.
- Avatar.
- Tooltip.
- Dialog dan modal.
- Dropdown menu.
- Tabs.
- Breadcrumb.
- Pagination.
- Table.
- Loading indicator.
- Skeleton.
- Empty state.
- Error state.
- Toast atau notification feedback.

Komponen harus mendukung variasi yang memang diperlukan, misalnya ukuran, variant, state, dan disabled state.

### C. Application-specific components

Selain komponen dasar, identifikasi komponen khusus domain aplikasi.

Contohnya:

- Project card.
- Project status indicator.
- Project progress component.
- Project milestone.
- Timeline.
- Project activity item.
- Document item.
- Team member display.
- Client information panel.
- Project summary.
- Dashboard metric.
- Project data table.

Contoh tersebut bukan daftar fitur baru. Buat hanya jika komponen atau kebutuhan yang bersesuaian memang ditemukan dalam aplikasi aktual.

### D. Shared layouts dan role-specific layouts

Evaluasi kemungkinan penggunaan shared layout untuk:

- Public landing page.
- Project manager workspace.
- Client workspace.

Project manager dan client workspace boleh menggunakan beberapa komponen dasar yang sama, tetapi jangan memaksakan layout identik jika kebutuhan pengguna berbeda.

Pastikan komponen shared tidak membuat dependency yang tidak perlu antara halaman atau role.

### E. Component design rules

1. Hindari duplikasi implementasi komponen yang memiliki fungsi dan pola visual sama.
2. Jangan membuat komponen terlalu generik hingga sulit dipahami atau digunakan.
3. Hindari satu komponen besar yang menangani terlalu banyak tanggung jawab.
4. Pisahkan presentation dan logic jika hal tersebut membuat komponen lebih mudah dirawat.
5. Gunakan props dan TypeScript types yang jelas.
6. Pastikan state dan interaksi komponen bekerja sesuai kebutuhan.
7. Pertahankan aksesibilitas.
8. Ikuti konvensi folder dan penamaan yang sudah digunakan repository.
9. Jangan membuat abstraksi berlebihan untuk elemen yang hanya digunakan sekali dan tidak memiliki kebutuhan reuse.
10. Dokumentasikan komponen penting dan variasinya jika diperlukan.

### F. Component consistency audit

Setelah komponen dibangun, lakukan audit untuk memastikan:

- Komponen yang memiliki fungsi sama memiliki tampilan konsisten.
- Variant dan ukuran tidak digunakan secara sembarangan.
- Warna status memiliki makna yang konsisten.
- Focus, hover, active, disabled, loading, dan error states konsisten.
- Tidak ada duplikasi styling yang tidak perlu.
- Perubahan pada shared component tidak merusak halaman lain.

Hasil akhirnya adalah sistem komponen yang konsisten, reusable, dan mudah dikembangkan.

## 10. Cook iterative design loop

Setelah design brief dan visual direction siap, jalankan workflow Cook yang sebenarnya.

Prinsip utama:

**Build → Preview → Judge → Identify Weakest Area → Improve → Repeat**

Lakukan proses secara iteratif, bukan sekali implementasi lalu selesai.

Pada setiap iterasi:

1. Bangun atau perbaiki bagian desain yang diprioritaskan.
2. Jalankan aplikasi.
3. Preview hasil implementasi aktual.
4. Ambil screenshot halaman atau komponen yang relevan.
5. Evaluasi hasil menggunakan mekanisme judge/reviewer Cook.
6. Identifikasi kelemahan desain yang paling signifikan.
7. Tentukan perbaikan dengan dampak terbesar.
8. Implementasikan perbaikan.
9. Lakukan evaluasi kembali.

Jangan hanya menilai berdasarkan kode atau asumsi. Evaluasi harus berdasarkan hasil visual aktual.

### A. Evaluation criteria

Judge/reviewer perlu mengevaluasi:

- Kesesuaian dengan `design.md`.
- Konsistensi dengan referensi visual.
- Visual quality.
- Visual hierarchy.
- Layout dan spacing.
- Typography.
- Information architecture.
- Usability.
- Navigation quality.
- Interaction feedback.
- Responsive behavior.
- Component consistency.
- Product identity.
- Completeness halaman.
- Accessibility.
- Performance impact.

### B. Weakest-area prioritization

Jangan mengubah banyak bagian secara acak pada setiap iterasi.

Identifikasi bagian yang paling lemah, lalu prioritaskan perbaikan berdasarkan:

1. Dampak terhadap usability.
2. Dampak terhadap visual quality.
3. Dampak terhadap konsistensi.
4. Dampak terhadap performa.
5. Tingkat kesulitan dan risiko implementasi.

Fokus pada perbaikan yang paling berdampak terlebih dahulu.

### C. Screenshot-based evaluation

Gunakan screenshot atau browser preview untuk mengevaluasi hasil.

Periksa setidaknya:

- Landing page desktop.
- Landing page mobile.
- Project manager workspace desktop.
- Project manager workspace mobile.
- Client workspace desktop.
- Client workspace mobile.

Untuk halaman turunan, pilih halaman representatif berdasarkan hasil audit dan pastikan seluruh halaman tetap diperiksa sebelum finalisasi.

Jangan menganggap sebuah halaman selesai hanya karena tampilannya baik pada satu ukuran layar.

### D. Iteration artifacts

Pertahankan catatan proses Cook sesuai mekanisme skill, termasuk jika tersedia:

- Design brief.
- Configuration.
- Iteration log.
- Screenshot.
- Judge/reviewer results.
- Scores.
- Progress artifacts.
- Final evaluation.

Jangan menghapus hasil iterasi sebelumnya jika Cook memerlukan riwayat untuk evaluasi.

## 11. Time and iteration budget

Gunakan batas awal berikut sebagai target eksekusi:

- Target durasi: **60 menit**.
- Budget iterasi awal: **maksimal 5 putaran**.
- Prioritaskan pengalaman inti dibandingkan detail dekoratif.
- Jangan menghabiskan seluruh waktu hanya untuk memoles animasi atau elemen visual kecil.
- Berhenti ketika target kualitas tercapai atau batas iterasi habis.

Jika Cook mendukung konfigurasi scoring target, gunakan:

- Target overall score: **90/100**.
- Tidak ada critical usability issue.
- Tidak ada critical functional issue.
- Tidak ada inkonsistensi besar dengan design system dan referensi utama.

Jangan membuat atau mengarang skor.

Jika Cook tidak menyediakan mekanisme scoring yang sesuai, gunakan evaluasi yang benar-benar didukung skill dan dokumentasikan keterbatasannya.

### Strategi prioritas waktu

Gunakan alokasi waktu sebagai panduan, bukan alasan untuk melewati tahap penting:

1. Discovery, audit, dan design brief.
2. Visual research dan design system.
3. Foundation dan reusable components.
4. Implementasi halaman inti.
5. Preview, judge, dan iterative improvement.
6. Responsive refinement dan validasi akhir.

Prioritaskan bagian yang paling banyak digunakan dan memiliki dampak terbesar terhadap keseluruhan produk.

Jika batas waktu 60 menit tidak realistis untuk keseluruhan cakupan aplikasi, jangan mengorbankan kualitas atau mengklaim semua halaman selesai. Selesaikan prioritas inti, dokumentasikan progres, dan jelaskan pekerjaan yang masih tersisa.

Batas lima iterasi adalah batas awal workflow, bukan izin untuk melewati validasi fungsional.

Jika target kualitas belum tercapai setelah lima iterasi, laporkan kelemahan yang masih ada dan rekomendasikan iterasi tambahan. Jangan memalsukan hasil agar terlihat mencapai target.

## 12. Strategi implementasi redesign

Lakukan redesign secara bertahap.

### Tahap 1 — Foundation

Perbaiki fondasi visual terlebih dahulu:

- Design tokens.
- Typography.
- Spacing.
- Color usage.
- Border dan radius.
- Shadow.
- Iconography.
- Button.
- Input.
- Card.
- Badge dan status indicator.
- Modal, dropdown, tooltip, dan komponen dasar lainnya jika digunakan.

Bangun atau rapikan reusable components berdasarkan kebutuhan aktual.

### Tahap 2 — Application shell

Evaluasi dan perbaiki:

- Sidebar.
- Top navigation.
- Breadcrumb.
- Page header.
- Content container.
- Navigation states.
- Responsive navigation.

Pastikan shell yang digunakan oleh project manager dan client workspace konsisten tanpa memaksakan layout yang sama jika kebutuhan kedua role berbeda.

### Tahap 3 — Landing page

Implementasikan desain landing page berdasarkan:

- Konten aktual yang tersedia.
- `design.md`.
- Gambar referensi yang diberikan.
- Hasil riset Land-book.

Pertahankan konten dan elemen 3D yang sudah ada. Perbaiki komposisi, hierarchy, spacing, dan visual storytelling.

### Tahap 4 — Project manager workspace

Redesign seluruh halaman yang termasuk dalam pengalaman project manager berdasarkan hasil audit dan referensi Mobbin.

Pastikan desain mendukung alur kerja yang benar-benar tersedia di aplikasi.

### Tahap 5 — Client workspace

Redesign seluruh halaman client workspace dengan fokus pada kemudahan memahami status, progres, dan informasi proyek.

Jaga konsistensi visual dengan keseluruhan produk.

### Tahap 6 — Responsive refinement

Optimalkan seluruh pengalaman pada:

- Desktop.
- Tablet.
- Mobile.

Jangan hanya mengecilkan layout desktop untuk mobile.

Perhatikan perubahan struktur navigasi, hierarki konten, tabel, form, modal, dan interaksi pada layar kecil.

## 13. Performance-first implementation

Performa merupakan salah satu prioritas utama proyek ini.

Jangan mengorbankan performa hanya demi efek visual.

Ketentuan:

- Optimalkan gambar dan asset 3D yang sudah tersedia.
- Gunakan format gambar modern jika sesuai.
- Hindari memuat asset besar sebelum dibutuhkan.
- Gunakan lazy loading untuk konten non-kritis.
- Hindari dependency besar yang tidak diperlukan.
- Hindari animasi berlebihan.
- Gunakan animasi yang efisien dan tidak mengganggu interaksi.
- Minimalkan layout shift.
- Hindari re-render React yang tidak diperlukan.
- Hindari duplikasi komponen dan styling.
- Pastikan tidak ada pemanggilan data yang tidak diperlukan.
- Jangan melakukan optimasi prematur yang justru memperumit implementasi.

Perhatikan metrik seperti:

- Largest Contentful Paint (LCP).
- Interaction to Next Paint (INP).
- Cumulative Layout Shift (CLS).
- Total page weight.
- JavaScript bundle size.
- Waktu loading halaman.

Jika memungkinkan, gunakan Lighthouse atau alat pengukuran performa yang tersedia.

Catat kondisi awal dan hasil setelah redesign. Jangan mengklaim peningkatan performa tanpa pengukuran yang mendukungnya.

## 14. Accessibility dan usability

Pastikan hasil redesign tetap memperhatikan:

- Semantic HTML.
- Kontras warna yang memadai.
- Keyboard navigation.
- Focus states.
- Label dan instruksi form.
- Accessible buttons dan links.
- Ukuran target interaksi yang memadai.
- Feedback yang jelas untuk tindakan pengguna.
- Status yang tidak hanya dibedakan berdasarkan warna.

Desain harus mudah digunakan, bukan hanya terlihat menarik.

## 15. Batasan perubahan

Ini merupakan redesign terhadap aplikasi yang sudah berfungsi.

**Jangan menghapus fitur, mengubah business logic, atau mengubah alur kerja pengguna hanya demi menyederhanakan desain.**

Ketentuan:

1. Pertahankan seluruh fitur yang sudah tersedia.
2. Pertahankan route dan hak akses setiap role.
3. Pertahankan integrasi frontend-backend.
4. Pertahankan validasi dan perilaku form.
5. Pertahankan proses CRUD dan interaksi data.
6. Pertahankan authentication dan authorization.
7. Jangan mengubah struktur database tanpa persetujuan.
8. Jangan menggunakan data dummy sebagai pengganti data aktual.
9. Jangan membuat tombol yang hanya terlihat interaktif tetapi tidak memiliki fungsi.
10. Jangan menghapus informasi penting hanya untuk membuat layout terlihat minimalis.

Perubahan terhadap struktur komponen, layout, navigasi, dan pola interaksi diperbolehkan selama tidak merusak perilaku aplikasi.

Jika menemukan masalah pada fitur atau business logic yang menghalangi redesign, dokumentasikan terlebih dahulu. Jangan memperbaikinya dengan perubahan besar tanpa menjelaskan dampaknya.

## 16. Implementation constraints dan execution rules

Sebelum implementasi, pastikan kamu memahami kondisi aktual repository.

### A. Project inspection

- Periksa struktur direktori.
- Identifikasi framework dan dependency yang digunakan.
- Baca konfigurasi yang relevan.
- Identifikasi route dan halaman Inertia.
- Identifikasi shared layout dan reusable components.
- Identifikasi asset yang telah tersedia.
- Identifikasi styling convention.
- Periksa apakah sudah ada komponen atau design system yang dapat digunakan kembali.

Jangan mengganti infrastruktur atau konvensi proyek tanpa alasan yang jelas.

### B. Preserve existing implementation

- Pertahankan arsitektur aplikasi.
- Pertahankan integrasi backend dan frontend.
- Pertahankan kontrak data.
- Pertahankan perilaku fitur.
- Pertahankan autentikasi dan authorization.
- Pertahankan validasi.
- Jangan membuat backend functionality baru hanya untuk mendukung tampilan.
- Jangan mengubah business requirements secara diam-diam.

### C. Data and interaction integrity

- Gunakan data aktual dari aplikasi.
- Jika membutuhkan sample data untuk preview desain, tandai secara eksplisit sebagai mock data.
- Jangan mengganti data aktual dengan mock data dalam implementasi final.
- Jangan membuat fake integration.
- Jangan membuat tombol atau interaksi palsu yang terlihat berfungsi.
- Pastikan komponen interaktif memiliki perilaku yang sesuai dengan fitur yang sudah ada.

### D. Dependency management

- Gunakan dependency yang sudah tersedia.
- Jangan menambah package hanya karena ada alternatif yang lebih populer.
- Jika dependency baru benar-benar diperlukan, jelaskan manfaat, ukuran, dan dampaknya terhadap performa sebelum menggunakannya.
- Hindari library animasi atau visualisasi yang terlalu berat jika solusi yang lebih ringan sudah mencukupi.

### E. Execution discipline

- Jangan langsung mengubah semua halaman sebelum audit selesai.
- Jangan melewati design brief.
- Jangan melewati analisis referensi.
- Jangan melewati setup Cook.
- Jangan melewati preview dan judge/reviewer.
- Jangan menganggap screenshot sebagai bukti fitur sudah berfungsi.
- Jangan mengklaim halaman sudah selesai jika baru berupa mockup.
- Jangan mengklaim integrasi berfungsi jika hanya menampilkan data statis.
- Jangan mengklaim skor atau peningkatan performa tanpa hasil pengukuran.
- Jangan menyembunyikan keterbatasan akses atau tooling.

Jika menemukan kendala yang benar-benar menghalangi implementasi, dokumentasikan masalah dan dampaknya. Jika perubahan berisiko memengaruhi fitur atau business logic, berhenti dan minta persetujuan.

## 17. Validasi setelah implementasi

Setelah redesign, lakukan pemeriksaan menyeluruh.

### Functional regression

Pastikan:

- Semua route dapat diakses sesuai hak akses.
- Semua fitur lama tetap berfungsi.
- Form dapat dikirim dan divalidasi.
- CRUD tetap berjalan.
- Navigasi tidak rusak.
- Data aktual tetap ditampilkan.
- Tidak ada tombol atau link yang kehilangan fungsi.

### Visual regression

Periksa:

- Konsistensi design system.
- Layout antarhalaman.
- Typography.
- Spacing.
- Responsive behavior.
- Overflow.
- Alignment.
- Loading dan empty states.

### Responsive testing

Periksa minimal:

- Desktop.
- Tablet.
- Mobile.

Pastikan tidak ada horizontal overflow yang tidak disengaja, elemen terpotong, teks sulit dibaca, atau interaksi yang sulit digunakan.

### Technical validation

Jalankan command yang sesuai dengan konfigurasi repository untuk memeriksa:

- Production build.
- TypeScript.
- Linting.
- Test suite yang tersedia.
- Error pada browser console.
- Error pada Laravel log.

Jangan mengklaim validasi berhasil jika command atau pengujiannya belum benar-benar dijalankan.

## 18. Final deliverables dan documentation

Pada akhir pekerjaan, berikan dokumentasi yang mencakup:

1. **Initial UI/UX Audit**
   - Kondisi awal aplikasi.
   - Masalah yang ditemukan.
   - Prioritas perbaikan.

2. **Visual Research**
   - Referensi Land-book.
   - Referensi Mobbin.
   - Analisis dan alasan pemilihan referensi.
   - URL sumber yang dapat diverifikasi.
   - Keterbatasan akses jika ada.

3. **Design Direction**
   - Prinsip desain.
   - Penerapan `design.md`.
   - Analisis gambar referensi.
   - Perubahan atau pengembangan design system.

4. **Design System dan Reusable Components**
   - Design tokens.
   - Typography scale.
   - Color system.
   - Spacing dan layout rules.
   - Daftar reusable components.
   - Variasi dan states komponen.
   - Struktur shared layout.
   - Komponen domain-specific yang dibuat atau diperbarui.

5. **Implementation Summary**
   - Halaman yang telah diperbaiki.
   - Komponen yang dibuat atau diperbarui.
   - Struktur yang diubah.
   - File utama yang terdampak.

6. **Cook Iteration Log**
   - Hasil setiap iterasi.
   - Screenshot atau preview yang relevan.
   - Masalah yang ditemukan.
   - Perbaikan yang dilakukan.
   - Alasan keputusan desain.
   - Judge/reviewer results.

7. **Quality Evaluation**
   - Final quality score jika benar-benar disediakan Cook.
   - Hasil evaluasi usability.
   - Konsistensi desain.
   - Responsive evaluation.
   - Kelemahan yang masih ditemukan.

8. **Validation Report**
   - Hasil functional regression.
   - Hasil responsive testing.
   - Hasil technical validation.
   - Hasil pengukuran performa sebelum dan sesudah jika tersedia.

9. **Remaining Issues**
   - Masalah yang belum terselesaikan.
   - Keterbatasan yang ditemukan.
   - Rekomendasi iterasi tambahan.

10. **Execution Summary**
    - Waktu eksekusi aktual jika dapat diukur.
    - Jumlah iterasi yang benar-benar dilakukan.
    - Halaman yang selesai dan belum selesai.
    - File yang dibuat atau dimodifikasi.
    - Instruksi menjalankan dan preview aplikasi.

Dokumentasikan keputusan desain yang penting dan jelaskan bagaimana hasil akhir mempertahankan identitas visual referensi sekaligus memenuhi kebutuhan produk.

## 19. Standar kualitas akhir

Hasil akhir harus memenuhi prinsip berikut:

- Profesional dan memiliki karakter visual yang kuat.
- Terlihat seperti produk SaaS komersial yang matang.
- Konsisten pada seluruh halaman.
- Landing page memiliki visual storytelling yang baik.
- Project manager workspace mendukung produktivitas.
- Client workspace mudah dipahami oleh pengguna eksternal.
- Desktop dan mobile sama-sama dirancang dengan baik.
- Performa tetap menjadi prioritas.
- Tidak ada fitur lama yang rusak atau hilang.
- Reusable components digunakan secara tepat dan konsisten.
- Seluruh keputusan desain didukung audit, referensi, atau alasan usability yang jelas.

**Jangan terburu-buru mengubah seluruh aplikasi sekaligus. Prioritaskan pemahaman terhadap implementasi aktual, riset referensi, dan kualitas setiap iterasi.**

Mulailah dengan audit repository, membaca `design.md`, memeriksa gambar referensi landing page, dan memahami instruksi Cook. Setelah itu, susun design brief dan rencana redesign berdasarkan kondisi nyata aplikasi sebelum mulai melakukan implementasi.

Jika ada keputusan yang berpotensi mengubah fitur, business logic, atau pengalaman pengguna secara signifikan, berhenti dan minta persetujuan terlebih dahulu.

**Final execution instruction:**

Jangan mulai dari coding.

Mulailah dengan:

1. Inspect project repository.
2. Discover and read Cook skill instructions.
3. Read `design.md`.
4. Inspect the provided landing page reference image.
5. Audit all existing routes, pages, layouts, and components.
6. Research relevant references from Land-book and Mobbin.
7. Prepare the design brief and reusable design system strategy.
8. Establish the initial implementation priorities.
9. Execute the Cook build-preview-judge-improve loop.
10. Validate the final implementation.

Prioritaskan kualitas pengalaman pengguna, konsistensi desain, performa, dan keberhasilan mempertahankan seluruh fungsi aplikasi dibandingkan sekadar menyelesaikan sebanyak mungkin perubahan visual.