    <main>
      <?php if ($selected === ''): ?>
      <section class="booking-hero">
        <div class="container booking-hero-grid">
          <div>
            <div class="eyebrow">BOOK A CONSULTATION</div>
            <h1>Reserve a Time to Discuss <em>Your Matter.</em></h1>
            <p>
              Choose the area of law that fits your enquiry, share your details and select an
              available time. Bookings are confirmed instantly through the firm's Google Calendar.
            </p>
            <ul class="booking-facts">
              <li><b>Firm time zone</b><?= e($timezoneName) ?> (<?= e($timezoneLabel) ?>)</li>
              <li><b>Availability</b>Live, conflict-checked slots</li>
              <li><b>Confirmation</b>Sent by email</li>
            </ul>
          </div>
          <aside class="booking-overview" aria-label="How booking works">
            <div class="booking-overview-title">How it works</div>
            <ol class="booking-overview-list">
              <li>
                <span>01</span>
                <div>
                  <strong>Select a service</strong>
                  <p>Choose the practice area closest to your matter.</p>
                </div>
              </li>
              <li>
                <span>02</span>
                <div>
                  <strong>Enter your details</strong>
                  <p>Your name, email and a short, non-confidential note.</p>
                </div>
              </li>
              <li>
                <span>03</span>
                <div>
                  <strong>Choose a time</strong>
                  <p>Only genuinely available slots are offered.</p>
                </div>
              </li>
              <li>
                <span>04</span>
                <div>
                  <strong>Confirm</strong>
                  <p>The appointment is added to the firm's calendar.</p>
                </div>
              </li>
            </ol>
          </aside>
        </div>
      </section>

      <section class="section booking-flow" id="choose-service">
        <div class="container">
          <div class="booking-step-head">
            <span class="booking-step-no" aria-hidden="true">01</span>
            <div>
              <div class="eyebrow">STEP ONE</div>
              <h2>Select a Legal Service.</h2>
              <p>
                Every consultation begins with the right practice area. Choose one below, then
                continue to the calendar.
              </p>
            </div>
          </div>

          <form class="booking-service-form" method="get" action="<?= e(url('/book')) ?>">
            <fieldset class="booking-services">
              <legend class="booking-visually-hidden">Legal service</legend>
              <?php foreach (array_keys($services) as $index => $slug): ?>
                <?php $service = $services[$slug]; ?>
                <label class="booking-service">
                  <input
                    type="radio"
                    name="service"
                    value="<?= e($slug) ?>"
                    <?= $slug === $selected ? 'checked' : '' ?>
                    required
                  />
                  <span class="booking-service-card">
                    <span class="booking-service-index"><?= e(str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT)) ?></span>
                    <strong><?= e($service['title']) ?></strong>
                    <span class="booking-service-copy"><?= e($service['summary']) ?></span>
                    <span class="booking-service-pick">SELECT &rarr;</span>
                  </span>
                </label>
              <?php endforeach; ?>
            </fieldset>

            <div class="booking-service-actions">
              <button class="btn" type="submit"<?= $bookingAvailable ? '' : ' disabled' ?>>CONTINUE &rarr;</button>
              <?php if ($bookingAvailable): ?>
                <p>Confirm your selected service on the next step, then open the firm's Google Calendar.</p>
              <?php else: ?>
                <p class="booking-unavailable-inline" role="status">Appointment booking is currently unavailable. Email or call the firm to arrange a time.</p>
              <?php endif; ?>
            </div>
          </form>
        </div>
      </section>

      <?php else: ?>
      <section class="section booking-schedule" id="schedule">
        <div class="container">
          <?php if (!$bookingAvailable): ?>
            <div class="booking-unconfigured">
              <span class="booking-badge">Appointment booking unavailable</span>
              <h1>Online booking is temporarily unavailable.</h1>
              <p>
                Email or call the firm and we will arrange a suitable time in
                <?= e($timezoneName) ?> (<?= e($timezoneLabel) ?>).
              </p>
              <div class="booking-contact-actions">
                <a class="btn" href="mailto:info@nsaliheen.com?subject=Consultation%20request">EMAIL THE FIRM</a>
                <a class="booking-btn-outline" href="tel:+8801713079046">+880 1713-079046</a>
              </div>
              <p><a class="text-link" href="<?= e(url('/book')) ?>#choose-service">CHANGE SERVICE &larr;</a></p>
              <?php if (config('env') === 'development'): ?>
                <p class="booking-dev-note">
                  <?php if (!$bookingEnabled): ?>
                    Developer note: online booking is disabled under Admin → Website Settings → Appointment Schedule.
                  <?php elseif ($bookingInvalid): ?>
                    Developer note: the saved booking URL is not a valid Google Calendar link. Update it in Admin → Website Settings.
                  <?php else: ?>
                    Developer note: no Google Calendar booking URL is configured in Admin → Website Settings.
                  <?php endif; ?>
                </p>
              <?php endif; ?>
            </div>
          <?php else: ?>
            <div class="booking-schedule-grid">
              <div class="booking-continue-panel">
                <span class="booking-badge">Step two · Ready to book</span>
                <h1>Choose Your Date and Time.</h1>
                <div class="booking-selected">
                  <div>
                    <span>Selected service</span>
                    <strong><?= e($selectedService['title']) ?></strong>
                  </div>
                  <a class="text-link" href="<?= e(url('/book')) ?>#choose-service">CHANGE SERVICE &larr;</a>
                </div>
                <a class="btn booking-continue-button" href="<?= e($bookingUrl) ?>" target="_blank" rel="noopener noreferrer">CONTINUE TO CALENDAR &rarr;</a>
                <p class="booking-continue-note">The calendar opens in a new tab. Mention <?= e($selectedService['title'] ?? 'your selected service') ?> in the booking note; your selection is not sent to Google automatically.</p>
              </div>

              <aside class="booking-schedule-aside">
                <h3>What to expect</h3>
                <ul>
                  <li>A confirmed appointment is added to the firm's calendar immediately.</li>
                  <li>The chosen slot closes as soon as it is booked, preventing double bookings.</li>
                  <li>A confirmation email is sent to the address you provide.</li>
                  <li>The confirmation includes links to reschedule or cancel.</li>
                </ul>
                <div class="booking-tz">
                  <strong>Dhaka time</strong>
                  Appointments are held in <?= e($timezoneName) ?> (<?= e($timezoneLabel) ?>). The calendar shows the equivalent time in your own zone.
                </div>
                <p class="booking-privacy">
                  Please keep the booking note brief and non-confidential. Secure document sharing is
                  arranged separately after the consultation is confirmed.
                </p>
              </aside>
            </div>
          <?php endif; ?>
        </div>
      </section>
      <?php endif; ?>

      <section class="booking-next">
        <div class="container">
          <div class="booking-next-grid">
            <article class="booking-next-item">
              <span>01</span>
              <h3>Confirmed Instantly</h3>
              <p>The appointment appears in the firm's Google Calendar the moment it is booked.</p>
            </article>
            <article class="booking-next-item">
              <span>02</span>
              <h3>No Double Bookings</h3>
              <p>Availability is checked against the firm's calendar, so a booked time disappears.</p>
            </article>
            <article class="booking-next-item">
              <span>03</span>
              <h3>Email Confirmation</h3>
              <p>A confirmation and calendar invitation is sent to the address you provide.</p>
            </article>
          </div>
        </div>
      </section>
    </main>
