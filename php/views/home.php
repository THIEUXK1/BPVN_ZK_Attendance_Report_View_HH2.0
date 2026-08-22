<!-- Sidebar bên trái -->
<div style="width:240px; height:100vh; position:fixed; top:0; left:0; background-color:#198754; color:white; display:flex; flex-direction:column; padding-top:1rem; box-shadow:2px 0 10px rgba(0,0,0,0.1); z-index:10;">

    <div style="font-weight:bold; font-size:1.3rem; text-align:center; margin:0 10px 1.5rem 10px; padding:10px; border:2px solid white; border-radius:10px; background-color:rgba(255,255,255,0.15);">
        🌱 HoaiHoaiHR
    </div>

    <a href="<?= url('/ZK_Attendance_Report_View/IndexA') ?>"
       style="color:white; text-decoration:none; padding:10px 20px; display:block; border-radius:0.5rem; margin:2px 10px;">
        📊 Báo cáo chấm công (ZK)
    </a>

    <footer style="margin-top:auto; padding:10px; text-align:center; font-size:0.9rem; color:#ccc;">
        © 2025 HoaiHoaiHR
    </footer>
</div>

<!-- Nội dung chính căn giữa toàn màn hình -->
<div style="position:relative; height:100vh; display:flex; justify-content:center; align-items:center; background:linear-gradient(135deg,#e6ffed,#c9ffd7); font-family:'Segoe UI',Roboto,sans-serif; overflow:hidden;">

    <div style="position:absolute; left:50%; transform:translateX(-50%); text-align:center; background:rgba(255,255,255,0.9); backdrop-filter:blur(10px); box-shadow:0 12px 45px rgba(0,0,0,0.12); border-radius:30px; padding:40px 60px; display:flex; flex-direction:column; align-items:center;">

        <!-- Logo -->
        <div id="logo" style="width:200px; height:200px; border-radius:50%; background:conic-gradient(from 180deg,#a8f0be,#7ae69c,#47d476); display:flex; align-items:center; justify-content:center; font-size:120px; box-shadow:0 15px 45px rgba(0,0,0,0.15); transition:all 0.4s ease;">🌱</div>

        <!-- Tiêu đề -->
        <h1 style="margin-top:30px; font-size:60px; color:#0f5120; display:flex; justify-content:center; align-items:center; gap:12px;">
            Hoài Hoài
            <span style="background:linear-gradient(90deg,#2f9e44,#17632a); color:#fff; padding:12px 24px; border-radius:999px; font-size:24px;">siêu đẹp</span>
        </h1>

        <!-- Mô tả -->
        <p style="font-size:18px; color:#333; opacity:0.9; margin-top:15px; max-width:600px;">
            Một biểu tượng cực lớn — năng lượng cực mạnh 🌱
            Tỏa sáng ngay giữa màn hình, không bị che bởi sidebar.
        </p>
    </div>
</div>

<!-- Hiệu ứng chuyển động logo -->
<script>
    const logo = document.getElementById('logo');
    let step = 0;
    setInterval(() => {
        logo.style.transform = `translateY(${Math.sin(step / 10) * 15}px) rotate(${Math.sin(step / 20) * 6}deg)`;
        step++;
    }, 40);
</script>
