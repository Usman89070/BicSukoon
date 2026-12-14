import { useEffect } from 'react'
import { Navigate, Route, Routes } from 'react-router-dom'
import SiteLayout from '../../layouts/SiteLayout'
import SukoonHome from './pages/Home'
import { lazyPage, preloadPages } from '../../utils/lazyPage'

const FacilityPage = lazyPage(() => import('../../templates/FacilityPage'))
const StatusPage = lazyPage(() => import('../../templates/StatusPage'))
const SeniorsLiving = lazyPage(() => import('./pages/SeniorsLiving'))
const ChildcarePage = lazyPage(() => import('../../templates/ChildcarePage'))
const NotFound = lazyPage(() => import('../../templates/NotFound'))
const GalleryPage = lazyPage(() => import('../../templates/GalleryPage'))
const SukoonDrive = lazyPage(() => import('../../templates/SukoonDrivePage'))

/** Sukoon Village website. */
export default function SukoonApp() {
  // fetch the other pages in the background, so menu links open at once
  useEffect(() => preloadPages(), [])
  return (
    <Routes>
      <Route element={<SiteLayout />}>
        <Route index element={<SukoonHome />} />
        {/* the Vision page is off on Sukoon; old links go to the home page */}
        <Route path="vision" element={<Navigate to="/" replace />} />
        <Route path="seniors-living" element={<SeniorsLiving />} />
        <Route path="lifestyle-centre" element={<FacilityPage id="lifestyle-centre" />} />
        <Route path="childcare-centre" element={<ChildcarePage />} />
        {/* the Current Status page, now named Project Updates; the old address goes there */}
        <Route path="project-updates" element={<StatusPage />} />
        <Route path="project-status" element={<Navigate to="/project-updates" replace />} />
        <Route path="gallery" element={<GalleryPage project="sukoon" />} />
        <Route path="sukoon-drive" element={<SukoonDrive />} />
        {/* each site shows only its own gallery; older links land on it */}
        <Route path="gallery/:project" element={<Navigate to="/gallery" replace />} />
        {/* the Contact page is off on Sukoon for now; old links go to the home page */}
        <Route path="contact" element={<Navigate to="/" replace />} />
        <Route path="*" element={<NotFound />} />
      </Route>
    </Routes>
  )
}
