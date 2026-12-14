import { timeline, timelineIntro } from '../../../data/timeline'
import { imageFor } from '../../../utils/images'
import SectionHeader from '../../../components/common/SectionHeader'
import Reveal from '../../../components/common/Reveal'
import Timeline from '../../../components/timeline/Timeline'
import FilmPlaylist from '../../../components/video/FilmPlaylist'
import PageShell from '../../../templates/PageShell'
import CtaBand from '../../../templates/CtaBand'

// the Sukoon Drive part of the BIC timeline (data/timeline.js)
const driveTimeline = timeline.bic.filter((m) => /sukoon drive/i.test(m.group ?? m.title))

/** Sukoon Drive: its film (from the admin panel's Current Status Videos, title "Sukoon Drive") and its timeline. */
export default function SukoonDrive() {
  return (
    <PageShell
      title="Sukoon Drive"
      lead="Photos and videos of Sukoon Drive"
      description="Sukoon Drive at the Brisbane Islamic Centre: film and projected timeline."
      media={{ image: imageFor('timeline-sukoon-drive'), label: 'Sukoon Drive' }}
    >
      <section className="section">
        <div className="container container--wide">
          <Reveal variant="scale"><FilmPlaylist onlyTitle="Sukoon Drive" showRow={false} /></Reveal>
        </div>
      </section>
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
