<?php
declare(strict_types=1);

/**
 * Seeds the public detail content, FAQs and engagement packages for the
 * existing service rows. Safe to re-run: existing records are never overwritten.
 *
 * Usage: php db/seeds/2026-11-15-service-catalog.php
 */

require __DIR__ . '/../../app/bootstrap_core.php';

use App\Database\Database;

$pdo = Database::connection();
$services = [];
foreach ($pdo->query('SELECT id, slug FROM services')->fetchAll() as $row) {
    $services[$row['slug']] = (int) $row['id'];
}

$catalog = [
    'corporate-governance' => [
        'title' => 'Online Corporate Governance',
        'tagline' => 'An outsourced company secretariat, delivered online.',
        'fee' => 10000,
        'overview' => [
            "Corporate governance works best as a routine, not a scramble before a filing deadline. This service gives your company a maintained governance function: board and AGM papers prepared on schedule, decisions recorded properly, and statutory registers kept current.",
            "The engagement is delivered remotely and coordinated with your directors and management. Physical originals are handled only where the law or a bank requires them, and every action is logged so the company always knows the state of its records.",
        ],
        'scope' => [
            'Board, committee and general meeting planning, notices and agendas',
            'Preparation and circulation of board papers, resolutions and minutes',
            'Maintenance of statutory registers, share records and director particulars',
            'Annual return, RJSC filings and governance calendar management',
            'Advice on quorum, voting, conflicts of interest and directors duties',
            'Governance health review and remediation plan for legacy records',
        ],
        'deliverables' => [
            'A dated governance calendar covering the next twelve months',
            'Board and AGM packs issued ahead of each meeting',
            'Signed minutes and a resolution register after every meeting',
            'A quarterly compliance certificate for the board',
            'A complete digital record set at the end of each quarter',
        ],
        'benefits' => [
            'Directors receive consistent, decision-ready papers',
            'Statutory deadlines are tracked instead of discovered',
            'Share and director records withstand bank and investor due diligence',
            'Institutional memory survives changes in management',
            'Reduced risk of invalid resolutions and procedural challenges',
        ],
        'process' => [
            'Introductory consultation and review of existing governance records',
            'Governance health check with a prioritised findings note',
            'Agreed calendar, document templates and approval workflow',
            'Scheduled board, AGM and filing support through the engagement',
            'Quarterly review with the board or nominated director',
        ],
        'fee_note' => 'Consultation fee is adjusted against the first engagement invoice.',
        'faqs' => [
            ['Do we need to hand over original documents?', 'In most cases no. Working documents are exchanged through the client portal. Where an original is legally required, we agree a signed handover and return process in advance.'],
            ['Can you work with our existing company secretary?', 'Yes. The service can operate as an additional control layer, prepare papers for your secretary to sign, or replace the outsourced function entirely.'],
            ['How quickly can a board meeting be convened?', 'A properly noticed meeting is usually prepared within five working days. Shorter timelines are possible where the articles and law permit, and are confirmed case by case.'],
        ],
        'packages' => [
            ['Governance Health Check', 20000, 'one_time', ['Review of registers, minutes and filings', 'Prioritised remediation note', 'One clarification call with directors']],
            ['Outsourced Company Secretariat', 45000, 'monthly', ['Board and AGM cycle management', 'Minutes and resolution register', 'Statutory register maintenance', 'Monthly governance calendar']],
            ['Full Governance Office', null, 'custom', ['Multi-entity governance coordination', 'Board committee support', 'Investor and due diligence packs', 'Custom reporting cadence']],
        ],
    ],
    'cyber-governance' => [
        'title' => 'Legal Cyber Risk',
        'tagline' => 'Legal controls for data, digital operations and incident response.',
        'fee' => 10000,
        'overview' => [
            "Cyber exposure is a legal exposure. A breach can trigger notification duties, contractual liability, regulatory scrutiny and director-level questions. This service translates technical risk into a legal control framework that management can actually operate.",
            "We work with your existing IT and security providers rather than duplicating them. The output is a set of policies, contract positions and response procedures that tell the business what to do, who decides and what must be documented.",
        ],
        'scope' => [
            'Cyber and data protection risk assessment against Bangladesh requirements',
            'Data protection policy, retention schedule and privacy notices',
            'Incident response protocol with roles, escalation and notification steps',
            'Vendor and cloud contract review for security, liability and data terms',
            'Employee acceptable-use, access and confidentiality policies',
            'Board-level cyber risk reporting and governance oversight',
        ],
        'deliverables' => [
            'A cyber legal risk register with owners and priorities',
            'An incident response playbook approved by management',
            'A data protection policy pack ready for adoption',
            'A vendor contract review report with redline recommendations',
            'A half-yearly board cyber risk summary',
        ],
        'benefits' => [
            'Clear legal decision paths during a live incident',
            'Contract terms that allocate security responsibility properly',
            'Evidence of management oversight for regulators and investors',
            'Reduced exposure to avoidable notification and liability failures',
            'Policies staff can follow without legal interpretation',
        ],
        'process' => [
            'Confidential scoping call and document request list',
            'Structured risk assessment with IT and business stakeholders',
            'Draft policies and playbook with a walkthrough session',
            'Management adoption, tabletop exercise and refinements',
            'Periodic review as systems, vendors or regulations change',
        ],
        'fee_note' => 'Incident response retainers are quoted separately from assessment work.',
        'faqs' => [
            ['Is this an IT security audit?', 'No. We assess legal obligations, contracts and governance. Technical testing is performed by qualified security professionals, and we can coordinate with them.'],
            ['Can you help during an active incident?', 'Yes. Existing retainer clients receive priority incident support under the agreed escalation terms.'],
            ['Will our information be kept confidential?', 'Assessment material is handled under professional confidentiality and shared only with the personnel you nominate.'],
        ],
        'packages' => [
            ['Cyber Risk Assessment', 25000, 'one_time', ['Legal risk register', 'Policy gap summary', 'Management briefing']],
            ['Ongoing Cyber Governance', 50000, 'monthly', ['Incident response protocol upkeep', 'Vendor contract review', 'Policy maintenance', 'Board cyber reporting']],
            ['Incident & Response Programme', null, 'custom', ['Tabletop exercises', 'Regulatory notification strategy', 'Multi-vendor coordination']],
        ],
    ],
    'labor-hr-governance' => [
        'title' => 'Labor Law Governance',
        'tagline' => 'Workforce documents and decisions that hold up.',
        'fee' => 10000,
        'overview' => [
            "Most employment disputes are decided on documents written long before the dispute. This service aligns contracts, HR policies and day-to-day decisions with Bangladesh labour law so that management action is defensible and staff know where they stand.",
            "We review the full employment lifecycle: hiring, attendance, leave, discipline, separation and settlement. The emphasis is on practical documents and manager guidance, not a shelf of unused policies.",
        ],
        'scope' => [
            'Employment contract and appointment letter review',
            'HR policy manual, service rules and code of conduct',
            'Working hours, leave, wage and overtime compliance review',
            'Probation, performance and termination documentation',
            'Workplace investigation and disciplinary procedure support',
            'Labour inspection response and remediation planning',
        ],
        'deliverables' => [
            'Updated employment contract templates by staff category',
            'An adopted HR policy manual with implementation notes',
            'A compliance findings report with severity ratings',
            'Manager checklists for discipline, exit and settlement',
            'A half-yearly labour compliance review',
        ],
        'benefits' => [
            'Terminations and disciplinary action supported by proper records',
            'Consistent treatment of employees across departments',
            'Fewer avoidable claims and inspection findings',
            'Clear manager guidance on difficult employment decisions',
            'Contracts that protect confidential information and IP',
        ],
        'process' => [
            'Review of contracts, policies and a sample of personnel files',
            'Compliance findings workshop with HR and management',
            'Drafting and adoption of revised documents',
            'Manager briefing on discipline, exit and documentation',
            'Periodic review and support for live employment matters',
        ],
        'fee_note' => 'Statutory filings and representation fees are quoted separately.',
        'faqs' => [
            ['Do you draft documents for our specific industry?', 'Yes. Templates are adapted to the company, staff categories and operational realities after the document review.'],
            ['Can you attend a labour inspection?', 'Regulatory representation is available as an add-on or under a custom engagement, subject to conflict checks.'],
            ['How long does a policy update take?', 'A standard review and redraft usually completes within three to five weeks, depending on company size and document availability.'],
        ],
        'packages' => [
            ['HR Documentation Review', 15000, 'one_time', ['Contract and policy review', 'Findings report', 'Priority template updates']],
            ['Workforce Compliance Retainer', 35000, 'monthly', ['Employment advice line', 'Policy upkeep', 'Discipline documentation support', 'Quarterly compliance review']],
            ['Employment Dispute Support', null, 'custom', ['Investigation support', 'Representation strategy', 'Settlement documentation']],
        ],
    ],
    'compliance-management' => [
        'title' => 'Compliance Supervision',
        'tagline' => 'One supervised calendar for tax, customs, VAT and licensing.',
        'fee' => 10000,
        'overview' => [
            "Regulatory obligations rarely sit in one department. Income tax, VAT, customs, licensing and sector rules each carry their own deadlines and evidence requirements. This service supervises the whole set so the board receives one reliable view.",
            "We maintain the compliance calendar, review submissions before filing and escalate issues early. Where a dispute arises, the same team can coordinate the response with your tax and customs advisers.",
        ],
        'scope' => [
            'Statutory filing calendar for tax, VAT, customs and licences',
            'Pre-filing review of returns and supporting documents',
            'Licence renewal tracking and evidence management',
            'Regulatory correspondence and notice management',
            'Quarterly compliance report to the board',
            'Customs and revenue dispute coordination',
        ],
        'deliverables' => [
            'A consolidated compliance calendar with named owners',
            'A monthly status report of filings and renewals',
            'A quarterly board compliance report',
            'A document evidence pack per filing cycle',
            'Escalation notes for any overdue or at-risk obligation',
        ],
        'benefits' => [
            'No deadline depends on memory or a single employee',
            'Board reporting shows obligations, not just assurances',
            'Early warning before penalties and licence lapses',
            'Consistent evidence for audits and inspections',
            'Clear accountability across finance and operations',
        ],
        'process' => [
            'Inventory of entities, registrations, licences and filing history',
            'Compliance calendar build and owner confirmation',
            'Pre-filing review cycle and monthly reporting',
            'Quarterly board reporting and issue review',
            'Ongoing supervision with annual recalibration',
        ],
        'fee_note' => 'Government fees, taxes and advisers fees are not included.',
        'faqs' => [
            ['Do you file returns on our behalf?', 'Filing remains with your authorised tax or finance personnel. We review and supervise the process, and can coordinate with your advisers.'],
            ['What happens if a deadline is missed?', 'We document the position, advise on voluntary correction options and coordinate the response. Remediation support is included in the retainer.'],
            ['Can this cover group companies?', 'Yes. Multi-entity supervision is available under a custom engagement with a consolidated calendar.'],
        ],
        'packages' => [
            ['Compliance Audit', 20000, 'one_time', ['Obligation inventory', 'Gap and risk report', 'Calendar setup']],
            ['Compliance Supervision', 40000, 'monthly', ['Monthly calendar management', 'Pre-filing review', 'Notice handling coordination', 'Quarterly board report']],
            ['Group Compliance Office', null, 'custom', ['Multi-entity calendar', 'Consolidated board reporting', 'Dispute coordination']],
        ],
    ],
    'board-decision-support' => [
        'title' => 'Board Decision Support',
        'tagline' => 'A clear legal view before the board commits.',
        'fee' => 10000,
        'overview' => [
            "Major decisions carry legal consequences that are difficult to reverse. This service gives directors a short, decision-focused risk note before they vote: the legal position, the exposure, the options and the conditions that should attach to approval.",
            "Notes are written for the boardroom, not the law library. Each one states the decision requested, the material risks, the recommended course and the record that should be created.",
        ],
        'scope' => [
            'Legal risk notes on proposed board decisions',
            'Advice on directors duties, conflicts and related-party transactions',
            'Review of transaction documents before board approval',
            'Regulatory approval and notification mapping',
            'Board resolution drafting and condition tracking',
            'Post-decision implementation checkpoints',
        ],
        'deliverables' => [
            'A written risk note per material decision',
            'A concise options and recommendation section',
            'Draft resolutions with conditions precedent',
            'A decision record suitable for the minute book',
            'A follow-up confirmation when conditions are met',
        ],
        'benefits' => [
            'Directors decide with the legal position stated plainly',
            'Conflicts and related-party issues surfaced before voting',
            'Decisions documented in a defensible form',
            'Fewer approvals that later require correction',
            'Faster board cycles with pre-read material',
        ],
        'process' => [
            'Brief intake with the proposed decision and timetable',
            'Document review and targeted clarification',
            'Risk note issued ahead of the board meeting',
            'Attendance at the meeting if requested',
            'Resolution and condition tracking after approval',
        ],
        'fee_note' => 'Urgent same-day notes may attract a priority fee, confirmed in advance.',
        'faqs' => [
            ['How long is a risk note?', 'Typically two to four pages, structured around the decision, risks, options and recommendation.'],
            ['Can you join the board meeting?', 'Yes, attendance can be included in a retainer or quoted per meeting.'],
            ['Is advice limited to Bangladesh law?', 'Yes. Where another jurisdiction is engaged, we coordinate with local counsel.'],
        ],
        'packages' => [
            ['Board Risk Note', 25000, 'one_time', ['Document review', 'Written risk note', 'Resolution draft']],
            ['Board Advisory Retainer', 45000, 'monthly', ['Priority note turnaround', 'Meeting attendance', 'Resolution tracking', 'Directors advice line']],
            ['Transaction Decision Support', null, 'custom', ['Complex transaction review', 'Regulatory mapping', 'Multi-party coordination']],
        ],
    ],
    'disciplinary-adr' => [
        'title' => 'Disciplinary Proceedings & ADR',
        'tagline' => 'Procedures that are fair, documented and hard to challenge.',
        'fee' => 10000,
        'overview' => [
            "A poorly run inquiry can turn a valid workplace concern into a legal liability. This service supports domestic inquiries and commercial disputes with a documented process, proper notice and reasoned findings.",
            "Where litigation is avoidable, we prepare the matter for mediation or arbitration. The aim is a defensible position and, where appropriate, a settlement the client can live with.",
        ],
        'scope' => [
            'Domestic inquiry planning, notices and procedure',
            'Evidence review and witness statement preparation',
            'Inquiry report drafting and findings',
            'Mediation and arbitration strategy',
            'Settlement terms and release documentation',
            'Enforcement and implementation follow-up',
        ],
        'deliverables' => [
            'An inquiry plan with timeline and roles',
            'Properly issued notices and record of proceedings',
            'A reasoned inquiry report',
            'An ADR strategy note with settlement parameters',
            'Executed settlement or award implementation steps',
        ],
        'benefits' => [
            'Procedural fairness that stands up to scrutiny',
            'A complete record if the matter escalates',
            'Faster resolution without unnecessary litigation',
            'Settlements documented to prevent reopening',
            'Management confidence in difficult conversations',
        ],
        'process' => [
            'Matter assessment and conflict check',
            'Procedure design and document issue',
            'Evidence and hearing support',
            'Report, negotiation or ADR session',
            'Settlement documentation and closure',
        ],
        'fee_note' => 'Court and arbitrator fees are billed at actuals.',
        'faqs' => [
            ['Can you act as the inquiry officer?', 'Yes, subject to conflict checks and the company rules. Alternatively we can advise an internal inquiry officer.'],
            ['Do you represent us in arbitration?', 'Yes. Representation is available under a custom engagement after a conflict check.'],
            ['Is ADR suitable for every dispute?', 'No. We assess enforceability, urgency and the relationship before recommending mediation or arbitration.'],
        ],
        'packages' => [
            ['Domestic Inquiry Support', 20000, 'one_time', ['Procedure design', 'Notice and record templates', 'Report review']],
            ['ADR Representation', 45000, 'one_time', ['Case preparation', 'Mediation or arbitration support', 'Settlement drafting']],
            ['Dispute Programme', null, 'custom', ['Multiple matters', 'Standby support', 'Management training']],
        ],
    ],
    'legal-financial-advisory' => [
        'title' => 'Legal & Financial Advisory',
        'tagline' => 'Legal structure for financing, investment and growth.',
        'fee' => 15000,
        'overview' => [
            "Financing, investment and cross-border arrangements succeed when the legal structure matches the commercial deal. This service advises on the documents, approvals and governance that make the transaction enforceable.",
            "We coordinate with chartered accountants, merchant banks and foreign counsel where the matter requires it, while keeping the legal position clear for directors and investors.",
        ],
        'scope' => [
            'Financing and security document review',
            'Shareholder, investment and subscription agreements',
            'Foreign investment and regulatory approval mapping',
            'Cross-border payment and remittance structuring',
            'Legal due diligence for transactions',
            'Directors duties and anti-money-laundering policies',
        ],
        'deliverables' => [
            'A transaction structure note with legal risks',
            'Marked-up transaction documents',
            'An approvals and conditions checklist',
            'A due diligence report with red flags',
            'Board-ready recommendation and closing steps',
        ],
        'benefits' => [
            'Deal terms that are enforceable in Bangladesh',
            'Approvals identified before signing, not after',
            'Investor questions answered with a clear legal record',
            'Coordinated advice across legal, tax and banking advisers',
            'Reduced closing delays from document defects',
        ],
        'process' => [
            'Transaction briefing and document intake',
            'Structure and approval mapping',
            'Document review, negotiation and redlines',
            'Closing checklist and condition tracking',
            'Post-closing governance and compliance steps',
        ],
        'fee_note' => 'Due diligence and foreign counsel costs are scoped separately.',
        'faqs' => [
            ['Do you provide tax advice?', 'We advise on the legal framework and coordinate with chartered accountants for tax computations and filings.'],
            ['Can you review documents governed by foreign law?', 'We identify issues and coordinate with qualified foreign counsel; we do not opine on foreign law ourselves.'],
            ['Is a retainer required?', 'A consultation can be booked first. Transaction work is usually scoped as a fixed or milestone-based engagement.'],
        ],
        'packages' => [
            ['Advisory Opinion', 30000, 'one_time', ['Document review', 'Written legal opinion', 'Follow-up call']],
            ['Commercial Advisory Retainer', 55000, 'monthly', ['Priority advisory access', 'Contract review allowance', 'Monthly legal risk summary']],
            ['Transaction Support', null, 'custom', ['Due diligence', 'Negotiation support', 'Closing coordination']],
        ],
    ],
    'legal-matters' => [
        'title' => 'Legal Matters',
        'tagline' => 'A single point of entry for general legal work.',
        'fee' => 10000,
        'overview' => [
            "Not every matter fits a standard service area. This engagement provides an initial assessment, a clear scope and a recommended path for general legal work, whether it is a contract question, a notice, a claim or a regulatory query.",
            "After the assessment, the matter is either handled directly or routed to the relevant specialist service with an agreed scope and fee.",
        ],
        'scope' => [
            'Initial matter assessment and conflict check',
            'Document review and issue identification',
            'Regulatory and procedural research',
            'Correspondence and notice drafting',
            'Settlement and negotiation support',
            'Referral coordination with specialist counsel',
        ],
        'deliverables' => [
            'A written matter assessment',
            'A proposed scope and fee structure',
            'A timeline and document checklist',
            'Draft correspondence where required',
            'A closing note when the matter concludes',
        ],
        'benefits' => [
            'A clear first step without committing to a large engagement',
            'Matters routed to the right specialist quickly',
            'Costs and scope agreed before work proceeds',
            'A documented record of advice and actions',
            'Continuity if the matter expands',
        ],
        'process' => [
            'Submit the matter through the client portal',
            'Conflict check and initial assessment',
            'Scope and fee confirmation',
            'Work performed or specialist referral',
            'Closing note and records handover',
        ],
        'fee_note' => 'The assessment fee is credited against the engagement fee if the matter proceeds.',
        'faqs' => [
            ['What counts as a legal matter?', 'Contracts, notices, claims, regulatory queries, corporate records and similar work that is not covered by a standard service package.'],
            ['How is a conflict check handled?', 'We check the parties involved before accepting the matter and confirm the outcome in writing.'],
            ['Can this be used for personal matters?', 'The client portal is designed for company matters. Personal matters are assessed separately.'],
        ],
        'packages' => [
            ['Initial Matter Assessment', 15000, 'one_time', ['Conflict check', 'Document review', 'Written assessment']],
            ['General Counsel Retainer', 30000, 'monthly', ['Advice allowance', 'Contract review', 'Priority response']],
            ['Project Matter', null, 'custom', ['Defined scope', 'Milestone fees', 'Specialist coordination']],
        ],
    ],
];

$insertContent = $pdo->prepare(
    'INSERT IGNORE INTO service_contents
        (service_id, public_title, tagline, overview, scope, deliverables, benefits, process, consultation_fee, fee_note, published)
     VALUES
        (:service, :title, :tagline, :overview, :scope, :deliverables, :benefits, :process, :fee, :note, 1)'
);
$insertFaq = $pdo->prepare(
    'INSERT IGNORE INTO service_faqs (service_id, question, answer, sort_order) VALUES (:service, :question, :answer, :sort)'
);
$insertPackage = $pdo->prepare(
    'INSERT IGNORE INTO service_packages (service_id, name, summary, price, billing_cycle, features, featured, sort_order)
     VALUES (:service, :name, :summary, :price, :cycle, :features, :featured, :sort)'
);

$summary = ['one_time' => 'Fixed-scope engagement', 'monthly' => 'Monthly retainer', 'custom' => 'Custom quotation'];

$counts = ['content' => 0, 'faqs' => 0, 'packages' => 0];
foreach ($catalog as $slug => $item) {
    if (!isset($services[$slug])) {
        fwrite(STDERR, "Skipped unknown service slug: {$slug}\n");
        continue;
    }
    $serviceId = $services[$slug];
    $insertContent->execute([
        ':service' => $serviceId,
        ':title' => $item['title'],
        ':tagline' => $item['tagline'],
        ':overview' => implode("\n\n", $item['overview']),
        ':scope' => implode("\n", $item['scope']),
        ':deliverables' => implode("\n", $item['deliverables']),
        ':benefits' => implode("\n", $item['benefits']),
        ':process' => implode("\n", $item['process']),
        ':fee' => $item['fee'],
        ':note' => $item['fee_note'],
    ]);
    $counts['content'] += $insertContent->rowCount();

    foreach ($item['faqs'] as $index => $faq) {
        $insertFaq->execute([
            ':service' => $serviceId,
            ':question' => $faq[0],
            ':answer' => $faq[1],
            ':sort' => $index + 1,
        ]);
        $counts['faqs'] += $insertFaq->rowCount();
    }

    foreach ($item['packages'] as $index => $package) {
        $insertPackage->execute([
            ':service' => $serviceId,
            ':name' => $package[0],
            ':summary' => $summary[$package[2]],
            ':price' => $package[1],
            ':cycle' => $package[2],
            ':features' => implode("\n", $package[3]),
            ':featured' => $index === 1 ? 1 : 0,
            ':sort' => $index + 1,
        ]);
        $counts['packages'] += $insertPackage->rowCount();
    }
}

echo "Seeded service catalogue: {$counts['content']} content rows, {$counts['faqs']} FAQs, {$counts['packages']} packages.\n";
