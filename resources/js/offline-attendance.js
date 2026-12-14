import { openDB } from 'idb';

const DB_NAME = 'musy-offline-db';
const DB_VERSION = 1;

async function getDb() {
    return openDB(DB_NAME, DB_VERSION, {
        upgrade(db) {
            if (!db.objectStoreNames.contains('snapshots')) {
                db.createObjectStore('snapshots', { keyPath: 'meetingUid' });
            }
            if (!db.objectStoreNames.contains('queue')) {
                const store = db.createObjectStore('queue', { keyPath: 'client_uuid' });
                store.createIndex('meetingUid', 'meetingUid', { unique: false });
            }
        },
    });
}

export async function saveSnapshot(meetingUid, data) {
    const db = await getDb();
    await db.put('snapshots', {
        meetingUid,
        participants: data.participants || [],
        filters: data.filters || { groups: [], positions: [] },
        downloadedAt: new Date().toISOString(),
    });
}

export async function getSnapshot(meetingUid) {
    const db = await getDb();
    return db.get('snapshots', meetingUid);
}

export async function enqueueAction(meetingUid, payload) {
    const db = await getDb();
    await db.put('queue', {
        ...payload,
        meetingUid,
        queuedAt: new Date().toISOString(),
    });
}

export async function getQueue(meetingUid) {
    const db = await getDb();
    const all = await db.getAllFromIndex('queue', 'meetingUid', meetingUid);
    return all.sort((a, b) => (a.queuedAt || '').localeCompare(b.queuedAt || ''));
}

export async function removeQueueItem(clientUuid) {
    const db = await getDb();
    await db.delete('queue', clientUuid);
}

window.MusyOffline = {
    saveSnapshot,
    getSnapshot,
    enqueueAction,
    getQueue,
    removeQueueItem,
};
