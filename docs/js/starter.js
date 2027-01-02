// Public starter. The website name is used only in the download and only on this device.
let starterLoading
function loadStarterFiles() {
  if (!starterLoading) {
    starterLoading = new Promise((resolve, reject) => {
      const script = document.createElement('script')
      script.src = 'js/starter-data.js?v=2.14.2'
      script.onload = () => {
        const files = window.websiteStarterFiles
        if (!files?.['START.md'] || !files['AGENTS.md'] || !files['CLAUDE.md']) return reject(Error('Missing starter'))
        resolve(files)
      }
      script.onerror = () => reject(Error('Could not load starter'))
      document.head.append(script)
    }).catch((error) => {
      starterLoading = null
      throw error
    })
  }
  return starterLoading
}

function validStarterName(name) {
  return /^[\p{L}\p{N}_][\p{L}\p{M}\p{N}_ .&()'-]{0,79}$/u.test(name) && !name.endsWith('.') && Boolean(safePath(name)) &&
    !/^(?:con|prn|aux|nul|com[1-9¹²³]|lpt[1-9¹²³]) *(?:\.|$)/i.test(name)
}

function starterForm(id) {
  const form = document.createElement('form')
  form.className = 'starterForm'
  form.lang = 'bn'
  const label = document.createElement('label')
  label.htmlFor = id
  label.textContent = 'Website-এর নাম'
  const input = document.createElement('input')
  Object.assign(input, { id, type: 'text', maxLength: 80, placeholder: 'My Website', autocomplete: 'off', enterKeyHint: 'go' })
  const submit = document.createElement('button')
  submit.type = 'submit'
  submit.className = 'btn solid'
  submit.textContent = 'Download ZIP'
  const row = document.createElement('div')
  row.append(input, submit)
  const status = document.createElement('p')
  status.id = id + '-status'
  status.setAttribute('role', 'status')
  input.setAttribute('aria-describedby', status.id)
  function reset() {
    input.removeAttribute('aria-invalid')
    status.textContent = 'Website-এর নাম লিখে Enter চাপুন।'
  }
  reset()
  input.addEventListener('input', reset)
  form.append(label, row, status)
  form.onsubmit = async (event) => {
    event.preventDefault()
    if (submit.disabled) return
    const name = input.value.trim().normalize('NFC')
    if (!validStarterName(name)) {
      input.setAttribute('aria-invalid', 'true')
      status.textContent = 'শুধু website-এর নাম দিন। অক্ষর, সংখ্যা, space বা hyphen ব্যবহার করুন।'
      input.focus()
      return
    }
    submit.disabled = input.readOnly = true
    status.textContent = 'ZIP তৈরি হচ্ছে…'
    try {
      const files = await loadStarterFiles()
      const items = Object.entries(files).map(([path, text]) => {
        const outPath = safePath(name + '/' + path)
        if (!outPath || typeof text !== 'string') throw Error('Invalid starter file')
        return { outPath, output: new Blob([text]) }
      })
      const zip = await makeZip(items, null)
      download(zip, name + '.zip')
      status.textContent = `পরের কাজ: ${name}.zip-এ right-click করে Extract All… চাপুন। তারপর বের হওয়া folder খুলুন।`
    } catch {
      status.textContent = 'ZIP তৈরি করা যায়নি। সংযোগ দেখে আবার Download ZIP চাপুন।'
    } finally {
      submit.disabled = input.readOnly = false
    }
  }
  return form
}

function starterPrompt() {
  const box = document.createElement('div')
  box.className = 'starterPrompt'
  const text = document.createElement('p')
  text.lang = 'en'
  text.textContent = 'Read START.md, AGENTS.md and PROGRESS.md in this folder. Review design/ or notes/order.md and help me start my website.'
  const copy = document.createElement('button')
  copy.type = 'button'
  copy.className = 'btn'
  copy.textContent = 'Copy first prompt'
  copy.onclick = async () => {
    try {
      await navigator.clipboard.writeText(text.textContent)
      copy.textContent = 'Copied'
    } catch {
      window.getSelection().selectAllChildren(text)
      copy.textContent = 'Press Ctrl+C'
    }
  }
  box.append(text, copy)
  return box
}

const publicStarter = document.getElementById('publicStarter')
if (publicStarter) publicStarter.append(starterForm('websiteName'))
document.getElementById('publicStarterPrompt')?.append(starterPrompt())
