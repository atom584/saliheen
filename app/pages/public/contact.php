    <main>
      <section class="section" id="contact">
        <div class="container">
          <div class="section-head">
            <div class="eyebrow">CONTACT US</div>
            <h2>Let's Start with a Conversation.</h2>
            <p>
              Tell us briefly about your enquiry. Please do not include confidential or sensitive
              documents in your initial message.
            </p>
          </div>
          <div class="contact-layout">
            <aside class="contact-box">
              <h2>How can we help?</h2>
              <p>
                Contact the firm to discuss your circumstances and ask whether it may be able to
                assist.
              </p>
              <div class="contact-item">
                <small>Email</small>
                <a href="mailto:info@nsaliheen.com">info@nsaliheen.com</a><br />
                <a href="mailto:nazmus.nazlee@gmail.com">nazmus.nazlee@gmail.com</a>
              </div>
              <div class="contact-item">
                <small>Phone</small><a href="tel:+8801713079046">+880 1713-079046</a>
              </div>
              <div class="contact-item">
                <small>Office</small><span>B176, Lane 23, DOHS, Mohakhali, Dhaka, Bangladesh</span>
              </div>
              <div class="contact-item">
                <small>Office hours</small><span>Saturday–Thursday, 10:00 AM–8:00 PM</span>
              </div>
            </aside>
            <form class="contact-form" id="contactForm">
              <div class="form-row">
                <div class="field">
                  <label for="name">Full name *</label
                  ><input id="name" name="name" autocomplete="name" required />
                </div>
                <div class="field">
                  <label for="email">Email address *</label
                  ><input id="email" name="email" type="email" autocomplete="email" required />
                </div>
              </div>
              <div class="field">
                <label for="topic">Area of enquiry</label
                ><select id="topic" name="topic">
                  <option>General legal enquiry</option>
                  <option>Contracts &amp; documentation</option>
                  <option>Property matter</option>
                  <option>Corporate &amp; commercial</option>
                  <option>Dispute resolution</option>
                  <option>Other</option>
                </select>
              </div>
              <div class="field">
                <label for="message">Brief message *</label
                ><textarea
                  id="message"
                  name="message"
                  required
                  placeholder="Briefly describe how the firm may contact you about your enquiry."
                ></textarea>
              </div>
              <button class="btn" type="submit">PREPARE EMAIL ENQUIRY ↗</button>
              <p class="form-note">
                Submitting this form opens a draft in your default email application. Review it
                before sending; the website does not send or store your message.
              </p>
              <p id="formStatus" role="status" aria-live="polite"></p>
            </form>
          </div>
        </div>
      </section>
      <section class="section" style="padding-top: 0">
        <div class="container">
          <div class="section-head">
            <div class="eyebrow">COMMON QUESTIONS</div>
            <h2>Before you get in touch.</h2>
          </div>
          <div class="faq">
            <details>
              <summary>Does this website provide legal advice?</summary>
              <p>
                No. Website content is general information only and does not create a lawyer-client
                relationship or replace advice on your specific circumstances.
              </p>
            </details>
            <details>
              <summary>How do I arrange a consultation?</summary>
              <p>
                Use the contact form to prepare an email enquiry, then confirm appointment
                availability directly with the firm.
              </p>
            </details>
            <details>
              <summary>What should I include in my first enquiry?</summary>
              <p>
                Share a brief, non-confidential overview and your preferred contact method. Wait for
                confirmation of secure document-sharing arrangements before sending sensitive
                records.
              </p>
            </details>
          </div>
        </div>
      </section>
      <section class="cta-band">
        <div class="container cta-inner">
          <div>
            <h2>Let's Start with a Conversation.</h2>
            <p>Contact the firm to discuss your circumstances and enquire about next steps.</p>
          </div>
          <a class="btn" href="<?= url('/contact#contact') ?>">CONTACT OUR TEAM ↗</a>
        </div>
      </section>
    </main>
