// Ask before deleting (kept in a file so the strict Content-Security-Policy allows it).
document.querySelectorAll('form.js-confirm').forEach((form) => {
  form.addEventListener('submit', (e) => {
    if (!window.confirm(form.dataset.confirm)) e.preventDefault()
  })
})

// Gallery form: show the video fields only for a video, and name the picture field to match.
document.querySelectorAll('form.form').forEach((form) => {
  const kinds = form.querySelectorAll('input[name="kind"]')
  const video = form.querySelector('.video-fields:not(.video-fields--always)')
  const label = form.querySelector('.js-photo-label')
  if (!kinds.length || !video) return
  const sync = () => {
    // a hidden kind field (Current Status Videos) means video only
    const isVideo = (form.querySelector('input[name="kind"]:checked') ?? form.querySelector('input[type="hidden"][name="kind"]'))?.value === 'video'
    video.hidden = !isVideo
    if (label) label.textContent = isVideo ? 'Cover picture (optional)' : 'Photo'
  }
  kinds.forEach((k) => k.addEventListener('change', sync))
  sync()
})

// Share Videos: copy a video's link
document.querySelectorAll('.js-copy').forEach((btn) => {
  btn.addEventListener('click', () => {
    const text = btn.dataset.copy
    const done = () => {
      const label = btn.textContent
      btn.textContent = 'Copied ✓'
      setTimeout(() => (btn.textContent = label), 1800)
    }
    if (navigator.clipboard?.writeText) navigator.clipboard.writeText(text).then(done, () => window.prompt('Copy this link:', text))
    else window.prompt('Copy this link:', text)
  })
})
