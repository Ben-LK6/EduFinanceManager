document.getElementById('togglePwd')?.addEventListener('click', function () {
    const input = document.getElementById('password');
    const icon  = document.getElementById('eyeIcon');
    const isHidden = input.type === 'password';
    input.type = isHidden ? 'text' : 'password';
    icon.classList.toggle('fa-eye',      !isHidden);
    icon.classList.toggle('fa-eye-slash', isHidden);
});
