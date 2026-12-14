import { useCallback, useState } from 'react'
import { timeline, timelineIntro } from '../data/timeline'
import { visualisationNote } from '../data/gallery'
import { useGallery } from '../hooks/useGallery'
import { GalleryThumb } from '../components/gallery/GalleryMedia'
import GalleryLightbox from '../components/gallery/GalleryLightbox'
import Icon from '../components/common/Icon'
import { imageFor } from '../utils/images'
import SectionHeader from '../components/common/SectionHeader'
import Reveal from '../components/common/Reveal'
import Timeline from '../components/timeline/Timeline'
import FilmPlaylist from '../components/video/FilmPlaylist'
import PageShell from '../templates/PageShell'
import CtaBand from '../templates/CtaBand'

// the Sukoon Drive part of the BIC timeline (data/timeline.js)
const driveTimeline = timeline.bic.filter((m) => /sukoon drive/i.test(m.group ?? m.title))

/**
 * Sukoon Drive: its first uploaded video as the large film, its photos and videos (admin panel → Gallery → "Sukoon Drive page")
 * and its timeline.
 */
export default function SukoonDrive() {
  const all = useGallery().filter((p) => p.project === 'sukoon-drive')
  // the large player: the first video uploaded for this page (admin panel → Gallery → "Sukoon Drive page");
  // it is not repeated in the grid under it
  const first = all.find((p) => p.kind === 'video')
  const film = first ? [{ id: first.id, title: first.title || 'Sukoon Drive', caption: '', src: first.video, youtube: first.youtube, cover: first.src }] : null
  const items = first ? all.filter((p) => p !== first) : all
  const [open, setOpen] = useState(null)
  const close = useCallback(() => setOpen(null), [])
  return (
    <PageShell
      title="Sukoon Drive"
      lead="Photos and videos of Sukoon Drive"
      description="Sukoon Drive, linking the Brisbane Islamic Centre and Sukoon Village: photos, videos and projected timeline."
      // the approved plan, shown whole (frame in the picture's own shape)
      media={{ image: imageFor('sukoon-drive-plan'), whole: true, zoom: true, label: 'Sukoon Drive – approved plan' }}
    >
      {film && (
        <section className="section">
          <div className="container container--wide">
            <Reveal variant="scale"><FilmPlaylist list={film} showRow={false} /></Reveal>
          </div>
        </section>
      )}
      {items.length > 0 && (
        <section className="section gallery-page">
          <div className="container container--wide">
            <p className="home-gallery__note">{visualisationNote}</p>
            <ul className="gallery-grid">
              {items.map((p, i) => (
                <Reveal as="li" key={p.id} delay={(i % 3) * 80} className="gallery-grid__item">
                  <button type="button" className={`gallery-card gallery-card--${p.kind}`} onClick={() => setOpen(i)} aria-label={`${p.kind === 'video' ? 'Play video' : 'View photo'}${p.title ? `: ${p.title}` : ''}`}>
                    <GalleryThumb item={p} />
                    <span className="gallery-card__shade" aria-hidden="true" />
                    {p.title && <span className="gallery-card__title">{p.title}</span>}
                    <span className="gallery-card__zoom" aria-hidden="true"><Icon name="expand" size={18} /></span>
                  </button>
                </Reveal>
              ))}
            </ul>
          </div>
        </section>
      )}
      {open !== null && <GalleryLightbox items={items} index={open} onClose={close} onGo={setOpen} />}
      <section className="section section--muted">
        <div className="container split">
          <SectionHeader eyebrow="Timeline" title={timelineIntro.bic.title} className="status-timeline__head" />
          <Timeline items={driveTimeline} ascending={timelineIntro.bic.ascending} />
        </div>
      </section>
      <CtaBand />
    </PageShell>
  )
}
