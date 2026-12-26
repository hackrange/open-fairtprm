<?php // Legal contract page: styles of the timeline (inside <style>). ?>
        .clm-tl { list-style:none; display:flex; flex-wrap:wrap; gap:14px 0; margin:0 0 4px; padding:0; }
        .clm-tl li { flex:0 1 auto; min-width:118px; padding:0 18px 0 0; font-size:13px; position:relative; }
        .clm-tl li::before { content:""; display:block; width:12px; height:12px; border-radius:50%; background:#0f766e; margin-bottom:6px; position:relative; z-index:1; }
        .clm-tl li:not(:last-child)::after { content:""; position:absolute; top:5px; left:12px; right:0; height:2px; background:#9ca3af; }
        .clm-tl li.live::before { box-shadow:0 0 0 4px #99f6e4; }
        .clm-tl li.ahead::before { background:#fff; border:2px solid #9ca3af; }
        .clm-tl li.ahead { color:#6b7280; }
        .clm-tl strong { display:block; color:#111827; }
        .clm-tl .ahead strong { color:#6b7280; font-weight:500; }
        .clm-wait { list-style:none; margin:0; padding:0; }
        .clm-wait li { display:flex; flex-wrap:wrap; align-items:center; gap:4px 10px; padding:8px 0; border-top:1px solid #e5e7eb; font-size:13px; }
        .clm-wait .who { display:flex; align-items:center; font-weight:600; color:#111827; }
        .clm-tl-head { display:flex; flex-wrap:wrap; justify-content:space-between; gap:4px 16px; margin-bottom:12px; }
        .clm-tl-head h2 { margin:0; }
        @media (max-width:640px) {
            .clm-tl { display:block; }
            .clm-tl li { padding:0 0 14px 24px; min-width:0; }
            .clm-tl li::before { position:absolute; left:0; top:3px; }
            .clm-tl li:not(:last-child)::after { top:9px; bottom:-3px; left:5px; right:auto; width:2px; height:auto; }
        }
