export default function Footer({ t }) {
  return (
    <footer className="footer">
      <div className="footer-grid">
        <div className="footer-contact">
          <div className="footer-row">
            <svg className="footer-icon" viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
              <path fill="currentColor" d="M12 2c3.866 0 7 3.055 7 6.824 0 4.79-5.273 10.8-6.241 11.87a1 1 0 0 1-1.518 0C10.273 19.624 5 13.614 5 8.824 5 5.055 8.134 2 12 2Zm0 4.3a2.6 2.6 0 1 0 0 5.2 2.6 2.6 0 0 0 0-5.2Z" />
            </svg>
            <div>
              <div>{t.footerAddress1}</div>
              {t.footerAddress2 && <div>{t.footerAddress2}</div>}
            </div>
          </div>
          {t.footerPhone && (
            <div className="footer-row">
              <svg className="footer-icon" viewBox="0 0 24 24" aria-hidden="true" xmlns="http://www.w3.org/2000/svg">
                <path fill="currentColor" d="M6.62 10.79a15.053 15.053 0 0 0 6.59 6.59l2.2-2.2a1 1 0 0 1 1.01-.24c1.11.37 2.3.57 3.53.57a1 1 0 0 1 1 1V20a1 1 0 0 1-1 1C10.61 21 3 13.39 3 4a1 1 0 0 1 1-1h3.49a1 1 0 0 1 1 1c0 1.23.2 2.42.57 3.53a1 1 0 0 1-.24 1.01l-2.2 2.25Z" />
              </svg>
              <div>{t.footerPhone}</div>
            </div>
          )}
        </div>
        <div className="footer-copy">{t.footerCopy}</div>
      </div>
    </footer>
  )
}
