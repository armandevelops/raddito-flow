// password.html: turns a password into the code for lock-key.js. Everything happens in this browser.
const $ = (id) => document.getElementById(id)
$('newLock').onsubmit = async (e) => {
  e.preventDefault()
  $('newSay').textContent = ''
  $('newDone').hidden = true
  if (!window.crypto?.subtle) return ($('newSay').textContent = 'Page-টা https:// দিয়ে খুলুন।')
  if ($('newPass').value !== $('newPass2').value) return ($('newSay').textContent = 'দুইটা password এক না।')
  $('newGo').disabled = true
  $('newCode').value = await lockCode($('newPass').value)
  $('newPass').value = $('newPass2').value = ''
  $('newGo').disabled = false
  $('newDone').hidden = false
  $('newCode').select()
}
$('newCopy').onclick = async () => {
  try {
    await navigator.clipboard.writeText($('newCode').value)
    $('newCopy').textContent = 'Copy হয়েছে'
    setTimeout(() => ($('newCopy').textContent = 'Code copy করুন'), 1600)
  } catch {
    $('newCode').select()
  }
}
