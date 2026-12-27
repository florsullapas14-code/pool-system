// Activities page: tap activities you are interested in and see the count
document.addEventListener('DOMContentLoaded', () => {
  const cards = document.querySelectorAll('.card');
  const sub = document.querySelector('.sub');
  const base = sub.textContent;
  cards.forEach(card => {
    card.tabIndex = 0;
    const toggle = () => {
      card.classList.toggle('selected');
      const n = document.querySelectorAll('.card.selected').length;
      sub.textContent = n ? `${n} activit${n > 1 ? 'ies' : 'y'} selected.` : base;
    };
    card.addEventListener('click', toggle);
    card.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
  });
});

// Booking page: date check and confirmation message
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('f'),
        inD = document.getElementById('in'), outD = document.getElementById('out'),
        room = document.getElementById('r'), guests = document.getElementById('g'),
        msg = document.getElementById('msg');
  const today = new Date().toISOString().slice(0, 10);
  inD.min = outD.min = today;
  inD.addEventListener('change', () => { outD.min = inD.value || today; });
  form.addEventListener('submit', e => {
    e.preventDefault();
    const nights = Math.round((new Date(outD.value) - new Date(inD.value)) / 864e5);
    if (nights > 0) {
      msg.textContent = `Request sent: ${room.value}, ${nights} night${nights > 1 ? 's' : ''}, ${guests.value} guest(s).`;
      msg.style.color = '#0b6b2a';
    } else {
      msg.textContent = 'Check-out must be after check-in.';
      msg.style.color = '#b00020';
    }
  });
});
fetch('save_booking.php', {
  method: 'POST',
  headers: {'Content-Type': 'application/json'},
  body: JSON.stringify({in: inD.value, out: outD.value, guests: guests.value, room: room.value})
}).then(r => r.json()).then(() => { msg.textContent = 'Booking saved!'; });

// Dining page: mark the meal that is open now
document.addEventListener('DOMContentLoaded', () => {
  const hour = new Date().getHours();
  const slots = [[6.5, 10], [11, 14], [17, 21]];
  const now = hour + new Date().getMinutes() / 60;
  document.querySelectorAll('.split .list:first-child .item').forEach((item, i) => {
    const [start, end] = slots[i] || [];
    if (start !== undefined && now >= start && now < end) {
      item.classList.add('open-now');
      item.querySelector('b').insertAdjacentText('beforeend', ' (open now)');
    }
  });
});

// Log-in page: demo check only, no real accounts
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('f'), err = document.getElementById('err');
  form.addEventListener('submit', e => {
    e.preventDefault();
    if (document.getElementById('p').value.length < 6) {
      err.textContent = 'Password must be at least 6 characters.';
      return;
    }
    try { sessionStorage.setItem('mariden_user', document.getElementById('u').value); } catch (_) {}
    location.href = 'home.html';
  });
});

// Services page: tap a service card to highlight it
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.card').forEach(card => {
    card.tabIndex = 0;
    const toggle = () => card.classList.toggle('selected');
    card.addEventListener('click', toggle);
    card.addEventListener('keydown', e => { if (e.key === 'Enter' || e.key === ' ') { e.preventDefault(); toggle(); } });
  });
});

// Support page: open the email app with the chosen topic
document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.split .list:first-child .item').forEach(item => {
    item.tabIndex = 0;
    item.style.cursor = 'pointer';
    const go = () => {
      const topic = item.querySelector('b').textContent;
      location.href = `mailto:hello@maridenresort.com?subject=${encodeURIComponent('Mariden Resort: ' + topic)}`;
    };
    item.addEventListener('click', go);
    item.addEventListener('keydown', e => { if (e.key === 'Enter') go(); });
  });
});


<script src="activities.js"></script>