// The password screen. It loads in the head, so nothing of the page shows before the password.
// It keeps visitors out of the screens. It cannot hide the files: this repository is public.
const lockRounds = 600000
const lockText = (bytes) =>
  btoa(String.fromCharCode(...bytes))
    .replace(/\+/g, '-')
    .replace(/\//g, '_')
    .replace(/=+$/, '')
const lockBytes = (text) => Uint8Array.from(atob(text.replace(/-/g, '+').replace(/_/g, '/')), (c) => c.charCodeAt(0))
const lockHash = async (bytes) => lockText(new Uint8Array(await crypto.subtle.digest('SHA-256', bytes)))
// Slow on purpose, so that guessing passwords from the public code takes long.
async function lockStretch(password, salt, rounds) {
  const raw = new TextEncoder().encode(password.normalize('NFKC'))
  const key = await crypto.subtle.importKey('raw', raw, 'PBKDF2', false, ['deriveBits'])
  return new Uint8Array(
    await crypto.subtle.deriveBits(
      { name: 'PBKDF2', hash: 'SHA-256', salt: lockBytes(salt), iterations: rounds },
      key,
      256,
    ),
  )
}
async function lockCode(password) {
  const salt = lockText(crypto.getRandomValues(new Uint8Array(16)))
  return ['flow1', lockRounds, salt, await lockHash(await lockStretch(password, salt, lockRounds))].join('.')
}

if (flowLock && document.documentElement.dataset.lock !== 'off') {
  const root = document.documentElement
  const keep = 'raddito.lock.v1'
  const days = 30
  const [, rounds, salt, hash] = flowLock.split('.')
  let screen
  root.classList.add('locked')

  const open = () => {
    root.classList.remove('locked')
    screen?.remove()
  }
  // Remembered is the stretched password, which nobody can make from the public code.
  const remembered = () => {
    for (const store of ['sessionStorage', 'localStorage']) {
      try {
        const saved = JSON.parse(window[store].getItem(keep))
        if (saved && saved.until > Date.now()) return saved.key
      } catch {}
    }
    return ''
  }
  const remember = (key, long) => {
    try {
      window[long ? 'localStorage' : 'sessionStorage'].setItem(
        keep,
        JSON.stringify({ key, until: Date.now() + days * 864e5 }),
      )
    } catch {}
  }

  const make = (tag, props, ...inside) => {
    const n = Object.assign(document.createElement(tag), props)
    n.append(...inside)
    return n
  }
  function ask() {
    const field = make('input', { type: 'password', id: 'lockField', autocomplete: 'current-password', required: true })
    const long = make('input', { type: 'checkbox', id: 'lockLong' })
    const go = make('button', { className: 'btn solid', type: 'submit', textContent: 'খুলুন' })
    const say = make('p', { className: 'lockSay' })
    say.setAttribute('role', 'alert')
    const form = make(
      'form',
      { className: 'panel' },
      make('h1', { textContent: 'Raddito Flow' }),
      make('p', { textContent: 'এই page দেখতে password দিন।' }),
      make('label', { htmlFor: 'lockField', textContent: 'Password' }),
      field,
      make('label', { className: 'option', htmlFor: 'lockLong' }, long, `এই browser-এ ${days} দিন মনে রাখুন`),
      go,
      say,
    )
    form.onsubmit = async (e) => {
      e.preventDefault()
      if (!window.crypto?.subtle) return (say.textContent = 'Page-টা https:// দিয়ে খুলুন।')
      go.disabled = true
      say.textContent = ''
      try {
        const key = await lockStretch(field.value, salt, Number(rounds))
        if ((await lockHash(key)) === hash) {
          remember(lockText(key), long.checked)
          return open()
        }
        say.textContent = 'Password মেলেনি। আবার দিন।'
        field.select()
      } catch {
        say.textContent = 'Password-এর code-টা ঠিক নেই। password.html থেকে নতুন code বানান।'
      }
      go.disabled = false
    }
    screen = make('div', { id: 'lockScreen', lang: 'bn' }, form)
    if (typeof starterForm === 'function') {
      const starter = make(
        'section',
        { className: 'panel starterInvite' },
        make('h2', { textContent: 'Website Starter' }),
        make('p', { textContent: 'Password ছাড়াই OpenCode বা Claude Code-এর জন্য project folder নিন।' }),
        starterForm('visitorWebsite'),
        make('a', { href: 'starter.html', textContent: 'ZIP নিয়ে কাজ শুরু করবেন যেভাবে →' }),
      )
      screen.append(starter)
    }
    document.body.prepend(screen)
    if (!screen.querySelector('.starterInvite')) field.focus()
  }

  // Dropped and pasted files must not reach the page behind the password screen.
  for (const name of ['drop', 'dragover', 'paste'])
    window.addEventListener(
      name,
      (e) => {
        if (!root.classList.contains('locked')) return
        e.stopImmediatePropagation()
        if (name !== 'paste') e.preventDefault()
      },
      true,
    )

  const ready = new Promise((done) =>
    document.readyState === 'loading' ? document.addEventListener('DOMContentLoaded', done, { once: true }) : done(),
  )
  ;(async () => {
    const key = remembered()
    try {
      if (key && (await lockHash(lockBytes(key))) === hash) return open()
    } catch {}
    await ready
    ask()
  })()
}
