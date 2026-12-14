import { useCallback, useState } from "react";
import { timeline, timelineIntro } from "../data/timeline";
import { useGallery } from "../hooks/useGallery";
import FilmFrame from "../components/video/FilmFrame";
import Logo from "../components/common/Logo";
import { SITE_ID } from "../site";
import GalleryLightbox from "../components/gallery/GalleryLightbox";
import Icon from "../components/common/Icon";
import { imageFor } from "../utils/images";
import SectionHeader from "../components/common/SectionHeader";
import Reveal from "../components/common/Reveal";
import Timeline from "../components/timeline/Timeline";
import FilmPlaylist from "../components/video/FilmPlaylist";
import PageShell from "../templates/PageShell";
import CtaBand from "../templates/CtaBand";

// the Sukoon Drive part of the BIC timeline (data/timeline.js)
const driveTimeline = timeline.bic.filter((m) =>
  /sukoon drive/i.test(m.group ?? m.title),
);

/**
 * Sukoon Drive: its first uploaded video as the large film, its photos and videos (admin panel → Gallery → "Sukoon Drive page")
 * and its timeline.
 */
export default function SukoonDrive() {
  const all = useGallery().filter((p) => p.project === "sukoon-drive");
  // the large player: the first video uploaded for this page (admin panel → Gallery → "Sukoon Drive page");
  // it is not repeated in the grid under it
  const first = all.find((p) => p.kind === "video");
  const film = first
    ? [
        {
          id: first.id,
          title: first.title || "Sukoon Drive",
          caption: "",
          src: first.video,
          youtube: first.youtube,
          cover: first.src,
        },
      ]
    : null;
  const items = first ? all.filter((p) => p !== first) : all;
  const [open, setOpen] = useState(null);
  const close = useCallback(() => setOpen(null), []);
  return (
    <PageShell
      title="Sukoon Drive"
      lead="Photos and videos of Sukoon Drive"
      description="Sukoon Drive, linking the Brisbane Islamic Centre and Sukoon Village: photos, videos and projected timeline."
      // the approved plan, shown whole (frame in the picture's own shape)
      media={{
        image: imageFor("sukoon-drive-plan"),
        whole: true,
        zoom: true,
        label: "Sukoon Drive – approved plan",
      }}
    >
      {/* the other photos and videos: boxes with the title under them, like the home page's film grid */}
      {(film || items.length > 0) && (
        <section className="section">
          <div className="container container--wide">
            {film && (
              <Reveal variant="scale">
                <FilmPlaylist list={film} showRow={false} />
              </Reveal>
            )}
            {items.length > 0 && (
              <div
                className={`playlist playlist--grid${film ? " home-film__status" : ""}`}
              >
                <ul
                  className="playlist__row"
                  aria-label="Sukoon Drive photos and videos"
                >
                  {items.map((p, i) => (
                    <li key={p.id} className="playlist__item">
                      <button
                        type="button"
                        className="playlist__btn"
                        onClick={() => setOpen(i)}
                        aria-label={`${p.kind === "video" ? "Play video" : "View photo"}${p.title ? `: ${p.title}` : ""}`}
                      >
                        <span className="playlist__thumb">
                          {p.src ? (
                            <img
                              className="video__thumb-photo"
                              src={p.src}
                              alt=""
                              loading="lazy"
                              decoding="async"
                            />
                          ) : p.video ? (
                            <FilmFrame src={p.video} />
                          ) : null}
                          {p.kind === "video" && (
                            <>
                              <span
                                className="playlist__logo"
                                aria-hidden="true"
                              >
                                <Logo
                                  project={
                                    SITE_ID === "sukoon" ? "sukoon" : "bic"
                                  }
                                  tone="dark"
                                  height={SITE_ID === "sukoon" ? 34 : 28}
                                  decorative
                                />
                              </span>
                              <span
                                className="playlist__play"
                                aria-hidden="true"
                              >
                                <Icon name="play" size={16} />
                              </span>
                            </>
                          )}
                        </span>
                        {p.title && (
                          <span className="playlist__title">{p.title}</span>
                        )}
                      </button>
                    </li>
                  ))}
                </ul>
              </div>
            )}
          </div>
        </section>
      )}
      {open !== null && (
        <GalleryLightbox
          items={items}
          index={open}
          onClose={close}
          onGo={setOpen}
        />
      )}
      <section className="section section--muted">
        <div className="container split">
          <SectionHeader
            eyebrow="Timeline"
            title={timelineIntro.bic.title}
            className="status-timeline__head"
          />
          <Timeline
            items={driveTimeline}
            ascending={timelineIntro.bic.ascending}
          />
        </div>
      </section>
      <CtaBand />
    </PageShell>
  );
}
