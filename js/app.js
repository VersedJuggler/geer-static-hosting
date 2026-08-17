(() => {
  const modal = document.querySelector('#feedback-modal');
  const form = document.querySelector('#lead-form');
  const formView = document.querySelector('#form-view');
  const successView = document.querySelector('#success-view');
  const errorMessage = document.querySelector('#form-error');
  const submitButton = form.querySelector('[type="submit"]');
  const menuButton = document.querySelector('.menu-toggle');
  const menu = document.querySelector('.main-nav');

  const brands = ['mms.jpg', 'kellogs.png', 'ahmad.jpg', 'rc.png', 'regionproduct.png', 'ruzik.png', 'maheev.png', 'maccoffee.png', 'greenfield.png', 'yarmarka.jpg', 'hvalynsk.jpg', 'sladkslob.png', 'mossa.jpg', 'ruscond.png', 'takf.jpg', 'magnit.png'];
  const logoTrack = document.querySelector('#logo-track');
  [...brands, ...brands].forEach((brand) => {
    const item = document.createElement('div');
    item.className = 'logo-item';
    const image = document.createElement('img');
    image.src = `img/${brand}`;
    image.alt = 'Логотип клиента';
    image.loading = 'lazy';
    item.append(image);
    logoTrack.append(item);
  });

  document.querySelector('#year').textContent = new Date().getFullYear();

  function openModal() {
    errorMessage.hidden = true;
    formView.hidden = false;
    successView.hidden = true;
    modal.hidden = false;
    document.body.style.overflow = 'hidden';
    window.setTimeout(() => form.querySelector('input[name="name"]').focus(), 50);
  }

  function closeModal() {
    modal.hidden = true;
    document.body.style.overflow = '';
  }

  document.querySelectorAll('[data-open-modal]').forEach((button) => button.addEventListener('click', openModal));
  document.querySelectorAll('[data-close-modal]').forEach((button) => button.addEventListener('click', closeModal));
  modal.addEventListener('mousedown', (event) => { if (event.target === modal) closeModal(); });
  document.addEventListener('keydown', (event) => { if (event.key === 'Escape' && !modal.hidden) closeModal(); });

  menuButton.addEventListener('click', () => {
    const open = menu.classList.toggle('open');
    menuButton.setAttribute('aria-expanded', String(open));
  });
  menu.querySelectorAll('a').forEach((link) => link.addEventListener('click', () => {
    menu.classList.remove('open');
    menuButton.setAttribute('aria-expanded', 'false');
  }));

  form.addEventListener('submit', async (event) => {
    event.preventDefault();
    errorMessage.hidden = true;
    submitButton.disabled = true;
    submitButton.firstChild.textContent = 'Отправляем… ';

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        headers: { Accept: 'application/json' },
        body: new FormData(form),
      });
      const result = await response.json().catch(() => ({}));
      if (!response.ok || !result.ok) throw new Error('Request failed');
      form.reset();
      formView.hidden = true;
      successView.hidden = false;
    } catch (error) {
      errorMessage.hidden = false;
    } finally {
      submitButton.disabled = false;
      submitButton.firstChild.textContent = 'Отправить заявку ';
    }
  });
})();
