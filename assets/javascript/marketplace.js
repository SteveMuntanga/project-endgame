function toggle_text(elem) {
    const textElement = document.getElementById(elem);
    textElement.classList.toggle('truncated');
}
function reformat(number) {

    number = Number(number);

    if(!Number.isFinite(Number(number)) || number < 0) {
        return 0;
    }

    if(number < 1000) {
        return number;
    }

    const units = [
        { value: 1000, unit: "K" },
        { value: 1000000, unit: "M" },
        { value: 1000000000, unit: "B" }
    ];

    for(const { value, unit } of units) {
        if(number < value * 1000) {
            const formatted = Math.round((number / value) * 10) / 10;

            return formatted.toString() + unit;
        }
    }

    return "999B+";
}

const REQUEST_TIMEOUT_MS = 5000;   // give up on the request after this long
const MIN_VISIBLE_MS = 800;        // optimistic state stays visible at least this long before a rollback

const sleep = (ms) => new Promise(resolve => setTimeout(resolve, ms));

// Server responded, but not with a usable success (locks until reload)
class LikeError extends Error {}

function render(icon, count_span, liked, count) {
    icon.classList.toggle('ri-heart-3-fill', liked);
    icon.classList.toggle('ri-heart-3-line', !liked);
    count_span.dataset.count = count;
    count_span.textContent = reformat(count);
}

async function send_like(listing_id) {
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), REQUEST_TIMEOUT_MS);

    try {
        const response = await fetch('http://192.168.43.122/projects/project-endgame/api/like.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ listing_id }),
            signal: controller.signal
        });

        // Backend only returns 200 on success, so anything else is a server-side failure
        if(response.status !== 200) throw new LikeError();

        let data;
        try {
            data = await response.json();
        } catch(e) {
            // Blank or malformed body = internal failure.
            // Anything else (AbortError, network drop mid-body) is a network issue, so rethrow as is.
            if(e instanceof SyntaxError) throw new LikeError();
            throw e;
        }

        if(data.success !== true ||
           typeof data.liked !== 'boolean' ||
           !Number.isSafeInteger(data.total_likes) ||
           data.total_likes < 0) {
            throw new LikeError();
        }

        return data;
    } finally {
        clearTimeout(timer);
    }
}

async function update_like_count(listing_id) {

    const count_span = document.getElementById(`count-${listing_id}`);
    if(!count_span) return;

    const icon = count_span.previousElementSibling;
    if(!icon) return;

    // After a server failure, do nothing until the page is reloaded
    if(count_span.dataset.state === 'failed') return;

    // Remember the last server-confirmed state (first tap only)
    if(count_span.dataset.serverCount === undefined) {
        count_span.dataset.serverCount = Number(count_span.dataset.count) || 0;
        count_span.dataset.serverLiked = icon.classList.contains('ri-heart-3-fill');
    }

    // 1. UI update: always happens immediately
    const liked = !icon.classList.contains('ri-heart-3-fill');
    const count = Math.max(0, (Number(count_span.dataset.count) || 0) + (liked ? 1 : -1));
    render(icon, count_span, liked, count);

    // 2. Request: only one runs at a time. If one is already in flight,
    // its loop below will notice the new UI state and sync it afterwards.
    if(count_span.dataset.state === 'loading') return;
    count_span.dataset.state = 'loading';

    const started = Date.now();

    try {
        // Keep syncing until the server matches what the user sees
        while(icon.classList.contains('ri-heart-3-fill') !== (count_span.dataset.serverLiked === 'true')) {

            const data = await send_like(listing_id);

            count_span.dataset.serverLiked = data.liked;
            count_span.dataset.serverCount = data.total_likes;
        }

        // UI and server agree, so show the authoritative count
        render(icon, count_span, count_span.dataset.serverLiked === 'true', Number(count_span.dataset.serverCount));
        count_span.dataset.state = 'idle';

    } catch(error) {
        // Keep the optimistic state visible long enough for the rollback to be noticeable
        await sleep(Math.max(0, MIN_VISIBLE_MS - (Date.now() - started)));

        // Always roll back to the last server-confirmed state
        render(icon, count_span, count_span.dataset.serverLiked === 'true', Number(count_span.dataset.serverCount));

        // LikeError = server answered but failed -> locked until reload
        // Anything else (offline, timeout) -> rollback only, user can retry
        count_span.dataset.state = (error instanceof LikeError) ? 'failed' : 'idle';
    }
}
document.addEventListener('click', (e) => {

    // Like button
    const like = e.target.closest('.like[data-listing-id]');
    if(like) {
        update_like_count(like.dataset.listingId);
        return;
    }

    // Expand/collapse listing text
    const info = e.target.closest('[data-toggle-text]');
    if(info) {
        toggle_text(info.dataset.toggleText);
    }
});