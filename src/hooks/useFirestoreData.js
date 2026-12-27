import { useEffect, useState } from 'react';
import { collection, query, where, orderBy, onSnapshot } from 'firebase/firestore';
import { db } from '../lib/firebase';

const NONE = [];

// Results are stored with the id they belong to (`key`), so one child's or
// user's data is never shown for another while the next query is loading.
function resultFor(state, key) {
  const current = Boolean(key) && state.key === key;
  return {
    data:    current ? state.data  : NONE,
    error:   current ? state.error : null,
    loading: Boolean(key) && !current,
  };
}

const INITIAL = { key: null, data: NONE, error: null };

function useCollection(collectionName, childId) {
  const [state, setState] = useState(INITIAL);

  useEffect(() => {
    if (!childId) return;

    const q = query(
      collection(db, collectionName),
      where('childId', '==', childId),
      orderBy('timestamp', 'desc'),
    );

    return onSnapshot(
      q,
      (snapshot) => {
        const data = snapshot.docs.map((doc) => {
          const d = doc.data();
          return {
            id: doc.id,
            ...d,
            // Normalize Firestore Timestamp → JS Date
            timestamp: d.timestamp?.toDate ? d.timestamp.toDate() : new Date(d.timestamp),
          };
        });
        setState({ key: childId, data, error: null });
      },
      (err) => {
        console.error(`Firestore [${collectionName}]:`, err.message);
        setState({ key: childId, data: NONE, error: err.message });
      },
    );
  }, [collectionName, childId]);

  return resultFor(state, childId);
}

export function useEpisodes(childId)    { return useCollection('episodes',      childId); }
export function useGILogs(childId)      { return useCollection('gi_logs',       childId); }
export function useHealthNotes(childId) { return useCollection('health_notes',  childId); }

export function useChildren(uid) {
  const [state, setState] = useState(INITIAL);

  useEffect(() => {
    if (!uid) return;

    const q = query(
      collection(db, 'children'),
      where('caregivers', 'array-contains', uid),
    );

    return onSnapshot(
      q,
      (snapshot) => {
        const data = snapshot.docs.map((doc) => ({ id: doc.id, ...doc.data() }));
        setState({ key: uid, data, error: null });
      },
      (err) => {
        console.error('Firestore [children]:', err.message);
        setState({ key: uid, data: NONE, error: err.message });
      },
    );
  }, [uid]);

  const { data, loading, error } = resultFor(state, uid);
  return { children: data, loading, error };
}
