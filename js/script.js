// Flasher – kleine Helfer im Browser. Die echte Prüfung passiert zusätzlich in PHP.
document.addEventListener('DOMContentLoaded', () => {
  // Mobile Navigation
  const menuKnopf = document.querySelector('.menu-knopf');
  const nav = document.getElementById('hauptnav');
  if (menuKnopf && nav) {
    menuKnopf.addEventListener('click', () => {
      const offen = nav.classList.toggle('offen');
      menuKnopf.setAttribute('aria-expanded', String(offen));
    });
  }

  // Karussell «Beliebteste Cocktails»
  document.querySelectorAll('[data-karussell]').forEach((k) => {
    const spur = k.querySelector('.karussell-spur');
    const schritt = () => (spur.querySelector('.karte')?.offsetWidth || 240) + 20;
    k.querySelector('.zurueck')?.addEventListener('click', () => spur.scrollBy({ left: -schritt(), behavior: 'smooth' }));
    k.querySelector('.vor')?.addEventListener('click', () => spur.scrollBy({ left: schritt(), behavior: 'smooth' }));
  });

  // Filter: Checkboxen und Sortierung schicken das Formular sofort ab
  document.querySelectorAll('form[data-auto]').forEach((form) => {
    form.querySelectorAll('input[type="checkbox"], select').forEach((el) => {
      el.addEventListener('change', () => form.submit());
    });
  });

  // Tabs auf der Produktseite
  document.querySelectorAll('[data-tabs]').forEach((box) => {
    const tabs = [...box.querySelectorAll('[role="tab"]')];
    const zeigen = (tab) => {
      tabs.forEach((t) => {
        const aktiv = t === tab;
        t.setAttribute('aria-selected', String(aktiv));
        t.tabIndex = aktiv ? 0 : -1;
        document.getElementById(t.getAttribute('aria-controls')).hidden = !aktiv;
      });
    };
    tabs.forEach((t, i) => {
      t.addEventListener('click', () => zeigen(t));
      t.addEventListener('keydown', (ev) => {
        const r = ev.key === 'ArrowRight' ? 1 : ev.key === 'ArrowLeft' ? -1 : 0;
        if (r) {
          const neu = tabs[(i + r + tabs.length) % tabs.length];
          zeigen(neu);
          neu.focus();
        }
      });
    });
  });

  // Alkoholgehalt nur aktiv, wenn «Alkohol: Ja» gewählt ist
  const gehalt = document.getElementById('alcohol_content');
  const alkRadios = document.querySelectorAll('.formular input[name="alcohol"]');
  if (gehalt && alkRadios.length) {
    const umschalten = () => {
      const ja = document.querySelector('.formular input[name="alcohol"]:checked')?.value === '1';
      gehalt.disabled = !ja;
      gehalt.closest('.feld').classList.toggle('inaktiv', !ja);
    };
    alkRadios.forEach((r) => r.addEventListener('change', umschalten));
    umschalten();
  }

  // F8: Eingaben prüfen, bevor ein Formular abgeschickt wird
  document.querySelectorAll('form[data-pruefen]').forEach((form) => {
    form.addEventListener('submit', (ev) => {
      form.querySelectorAll('.feld-fehler').forEach((el) => el.remove());
      form.querySelectorAll('[aria-invalid]').forEach((el) => el.removeAttribute('aria-invalid'));

      let erstesFeld = null;
      const fehler = (feld, text) => {
        feld.setAttribute('aria-invalid', 'true');
        const p = document.createElement('p');
        p.className = 'feld-fehler';
        p.textContent = text;
        feld.closest('.feld').appendChild(p);
        erstesFeld ??= feld;
      };

      form.querySelectorAll('input, select, textarea').forEach((feld) => {
        if (feld.disabled || ['radio', 'checkbox', 'hidden'].includes(feld.type)) return;
        const wert = feld.value.trim();

        if (feld.required && wert === '') {
          fehler(feld, 'Dieses Feld darf nicht leer sein.');
          return;
        }
        if (feld.id === 'alcohol_content' && wert === '') {
          fehler(feld, 'Bitte den Alkoholgehalt angeben.');
          return;
        }
        if (wert === '') return;

        if (feld.hasAttribute('data-zahl')) {
          const zahl = Number(wert.replace(',', '.'));
          if (Number.isNaN(zahl) || zahl < 0) {
            fehler(feld, 'Bitte eine Zahl eingeben, z. B. 12.90.');
          } else if (feld.id === 'alcohol_content' && (zahl <= 0 || zahl > 100)) {
            fehler(feld, 'Zwischen 0 und 100 %.');
          }
        }
        if (feld.type === 'number' && !/^\d+$/.test(wert)) {
          fehler(feld, 'Bitte eine ganze Zahl ab 0 eingeben.');
        }
        if (feld.type === 'email' && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(wert)) {
          fehler(feld, 'Bitte eine gültige E-Mail-Adresse eingeben.');
        }
        if (feld.pattern && !new RegExp('^(?:' + feld.pattern + ')$').test(wert)) {
          fehler(feld, 'Die PLZ hat 4 Ziffern.');
        }
      });

      if (erstesFeld) {
        ev.preventDefault();
        erstesFeld.focus();
      }
    });
  });
});
