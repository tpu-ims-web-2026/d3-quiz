document.addEventListener('DOMContentLoaded', () => {
  // 1. Live character counter for inputs with data-char-target
  document.querySelectorAll('[data-char-target]').forEach((input) => {
    const target = document.getElementById(input.dataset.charTarget);
    const max = parseInt(input.dataset.maxlength || input.getAttribute('maxlength') || '0', 10);
    if (!target || !max) return;
    const updateCount = () => {
      const len = input.value.length;
      target.textContent = `${len}/${max}`;
      target.style.color = len > max ? 'var(--bad)' : '';
    };
    input.addEventListener('input', updateCount);
    updateCount();
  });

  // 2. Show / hide password toggle
  document.querySelectorAll('[data-toggle-password]').forEach((btn) => {
    btn.addEventListener('click', () => {
      const input = document.getElementById(btn.dataset.togglePassword);
      if (!input) return;
      const isHidden = input.type === 'password';
      input.type = isHidden ? 'text' : 'password';
      btn.textContent = isHidden ? 'Hide' : 'Show';
    });
  });

  // 3. Live image preview + client-side file size & type check
  document.querySelectorAll('input[type="file"][data-preview]').forEach((fileInput) => {
    const preview = document.getElementById(fileInput.dataset.preview);
    const errBox = document.getElementById(fileInput.dataset.errorTarget || '');
    fileInput.addEventListener('change', () => {
      if (errBox) errBox.textContent = '';
      if (preview) {
        preview.classList.remove('visible');
        preview.removeAttribute('src');
      }
      const file = fileInput.files && fileInput.files[0];
      if (!file) return;

      const allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
      if (!allowed.includes(file.type)) {
        if (errBox) errBox.textContent = 'Only JPG, PNG, GIF, or WEBP images are allowed.';
        fileInput.value = '';
        return;
      }
      if (file.size > 1048576) {
        if (errBox) errBox.textContent = 'Cover image must be 1 MB or smaller.';
        fileInput.value = '';
        return;
      }
      if (preview) {
        const reader = new FileReader();
        reader.onload = (ev) => {
          preview.src = ev.target.result;
          preview.classList.add('visible');
        };
        reader.readAsDataURL(file);
      }
    });
  });

  // 4. Live quiz filter on list pages
  const liveFilter = document.getElementById('live-filter');
  if (liveFilter) {
    const items = Array.from(document.querySelectorAll('.quiz-item'));
    const emptyMsg = document.getElementById('live-filter-empty');
    liveFilter.addEventListener('input', () => {
      const term = liveFilter.value.trim().toLowerCase();
      let visibleCount = 0;
      items.forEach((item) => {
        const text = (item.dataset.search || item.textContent).toLowerCase();
        const show = term === '' || text.includes(term);
        item.classList.toggle('is-hidden', !show);
        if (show) visibleCount++;
      });
      if (emptyMsg) {
        emptyMsg.classList.toggle('is-hidden', visibleCount > 0 || items.length === 0);
      }
    });
  }

  // 5. Confirmation prompts for destructive or final-submit actions
  document.querySelectorAll('form[data-confirm]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      if (!window.confirm(form.dataset.confirm)) {
        e.preventDefault();
      }
    });
  });

  // 6. Client-side form validation (server-side validation still enforces everything)
  const setFieldError = (el, msg) => {
    if (!el) return;
    let err = el.parentElement.querySelector('.field-error[data-for="' + el.id + '"]');
    if (!err) {
      err = document.createElement('div');
      err.className = 'field-error';
      err.dataset.for = el.id || '';
      el.parentElement.appendChild(err);
    }
    err.textContent = msg;
  };

  const clearErrors = (form) => {
    form.querySelectorAll('.field-error[data-dynamic="1"]').forEach((n) => n.remove());
    form.querySelectorAll('.field-error[data-for]').forEach((n) => {
      if (!n.dataset.keep) n.textContent = '';
    });
  };

  const showDynamicError = (anchor, msg) => {
    const div = document.createElement('div');
    div.className = 'field-error';
    div.dataset.dynamic = '1';
    div.textContent = msg;
    anchor.insertAdjacentElement('afterend', div);
  };

  document.querySelectorAll('form[data-validate]').forEach((form) => {
    form.addEventListener('submit', (e) => {
      clearErrors(form);
      const mode = form.dataset.validate;
      let valid = true;

      if (mode === 'register') {
        const name = form.querySelector('#name');
        const email = form.querySelector('#email');
        const pass = form.querySelector('#password');
        const confirm = form.querySelector('#confirm');

        if (!name.value.trim() || name.value.trim().length > 80) {
          setFieldError(name, 'Enter your name (max 80 characters).');
          valid = false;
        }
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
          setFieldError(email, 'Enter a valid email address.');
          valid = false;
        }
        if (pass.value.length < 8) {
          showDynamicError(pass.closest('.password-wrap') || pass, 'Password must be at least 8 characters.');
          valid = false;
        }
        if (confirm.value !== pass.value) {
          showDynamicError(confirm.closest('.password-wrap') || confirm, 'Passwords do not match.');
          valid = false;
        }
      } else if (mode === 'login') {
        const email = form.querySelector('#email');
        const pass = form.querySelector('#password');
        if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email.value.trim())) {
          setFieldError(email, 'Enter a valid email address.');
          valid = false;
        }
        if (pass.value === '') {
          showDynamicError(pass.closest('.password-wrap') || pass, 'Enter your password.');
          valid = false;
        }
      } else if (mode === 'quiz') {
        const title = form.querySelector('#title');
        const desc = form.querySelector('#description');
        const cover = form.querySelector('#cover_image');

        if (!title.value.trim() || title.value.trim().length > 120) {
          setFieldError(title, 'Enter a title (max 120 characters).');
          valid = false;
        }
        if (desc && desc.value.trim().length > 300) {
          setFieldError(desc, 'Description must be 300 characters or fewer.');
          valid = false;
        }
        if (cover && cover.files && cover.files[0]) {
          const f = cover.files[0];
          if (f.size > 1048576) {
            setFieldError(cover, 'Cover image must be 1 MB or smaller.');
            valid = false;
          }
        }
      } else if (mode === 'question') {
        const qt = form.querySelector('#question_text');
        if (!qt.value.trim() || qt.value.trim().length > 300) {
          setFieldError(qt, 'Enter the question (max 300 characters).');
          valid = false;
        }
        ['a', 'b', 'c', 'd'].forEach((l) => {
          const opt = form.querySelector(`input[name="option_${l}"]`);
          if (!opt.value.trim() || opt.value.trim().length > 150) {
            showDynamicError(opt.closest('.opt-row') || opt, `Option ${l.toUpperCase()} is required (max 150 characters).`);
            valid = false;
          }
        });
      } else if (mode === 'take') {
        const cards = form.querySelectorAll('.card.q');
        cards.forEach((card) => {
          const checked = card.querySelector('input[type="radio"]:checked');
          if (!checked) {
            const err = document.createElement('div');
            err.className = 'field-error';
            err.dataset.dynamic = '1';
            err.textContent = 'Please select an answer for this question.';
            card.appendChild(err);
            valid = false;
          }
        });
        if (valid && !window.confirm('Submit your answers? You cannot retake this quiz.')) {
          valid = false;
        }
      }

      if (!valid) {
        e.preventDefault();
      }
    });
  });
});
