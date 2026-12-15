import { SITE_ID, site } from '../site'
import Reveal from '../components/common/Reveal'
import SectionHeader from '../components/common/SectionHeader'
import ContactSection from '../components/forms/ContactSection'
import VideoFeature from '../components/video/VideoFeature'
import PageShell from './PageShell'
import { pinmaps } from '../data/pinmap'
import { imageFor } from '../utils/images'

// the hero shows the same site picture that opens the home page
const heroImage = imageFor(pinmaps[SITE_ID].image)

export default function ContactPage() {
  return (
    <PageShell
      title="Contact Us"
      eyebrow="Get in touch"
      description={`Get in touch with the ${site.name} team.`}
      lead="Questions, enquiries or media — we would love to hear from you."
      heroSize="sm"
      media={{ image: heroImage, label: `${site.name} site` }}
    >
      <section className="section">
        <div className="container">
          <SectionHeader eyebrow="Get in touch" title="Send us a message" />
          <ContactSection />
        </div>
      </section>
      {/* the film under the form: removed on BIC */}
      {SITE_ID !== 'bic' && (
        <section className="section section--tight">
          <div className="container"><Reveal variant="scale"><VideoFeature id="sukoonContact" ratio="21 / 9" /></Reveal></div>
        </section>
      )}
    </PageShell>
  )
}
