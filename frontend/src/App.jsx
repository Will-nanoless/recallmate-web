import React, { useEffect, useState } from 'react';

const API_BASE = '/api';

export default function App() {
  const [tab, setTab] = useState('review');
  const [stats, setStats] = useState({ total_notes: 0, total_cards: 0, due_cards: 0, weekly_reviews: 0, tags: [] });
  const [notes, setNotes] = useState([]);
  const [selectedTag, setSelectedTag] = useState('');
  const [dueCards, setDueCards] = useState([]);
  const [flipped, setFlipped] = useState(false);

  const [title, setTitle] = useState('');
  const [content, setContent] = useState('');
  const [submitting, setSubmitting] = useState(false);
  const [statusMsg, setStatusMsg] = useState('');

  async function loadAll(tagFilter = selectedTag) {
    const [statsRes, cardsRes, notesRes] = await Promise.all([
      fetch(`${API_BASE}/stats.php`).then((r) => r.json()),
      fetch(`${API_BASE}/flashcards.php?due=1`).then((r) => r.json()),
      fetch(`${API_BASE}/notes.php${tagFilter ? `?tag=${encodeURIComponent(tagFilter)}` : ''}`).then((r) => r.json()),
    ]);
    setStats(statsRes);
    setDueCards(cardsRes.flashcards || []);
    setNotes(notesRes.notes || []);
    setFlipped(false);
  }

  useEffect(() => {
    loadAll();
  }, []);

  async function handleCreateNote(e) {
    e.preventDefault();
    if (!title.trim() || !content.trim()) return;
    setSubmitting(true);
    setStatusMsg('');
    try {
      const res = await fetch(`${API_BASE}/notes.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ title, content }),
      });
      const data = await res.json();
      if (!res.ok) throw new Error(data.error || '建立失敗');
      setTitle('');
      setContent('');
      setStatusMsg(`已建立筆記並生成 ${data.generated_cards} 張回想卡片（模式：${data.ai_mode}）`);
      await loadAll('');
      setTab('review');
    } catch (err) {
      setStatusMsg(err.message);
    } finally {
      setSubmitting(false);
    }
  }

  async function handleReview(cardId, quality) {
    await fetch(`${API_BASE}/review.php`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ flashcard_id: cardId, quality }),
    });
    await loadAll();
  }

  async function handleFilterTag(tag) {
    const nextTag = tag === selectedTag ? '' : tag;
    setSelectedTag(nextTag);
    await loadAll(nextTag);
    setTab('notes');
  }

  const currentCard = dueCards[0];

  return (
    <div className="min-vh-100 d-flex flex-column">
      <nav className="navbar navbar-dark" style={{ backgroundColor: '#0F4C5C' }}>
        <div className="container">
          <span className="navbar-brand fw-bold">RecallMate｜AI 主動回想學習系統</span>
          <div className="d-flex gap-2">
            <button className={`btn btn-sm ${tab === 'review' ? 'btn-warning' : 'btn-outline-light'}`} onClick={() => setTab('review')}>
              今日複習 ({stats.due_cards})
            </button>
            <button className={`btn btn-sm ${tab === 'create' ? 'btn-warning' : 'btn-outline-light'}`} onClick={() => setTab('create')}>
              新增筆記
            </button>
            <button className={`btn btn-sm ${tab === 'notes' ? 'btn-warning' : 'btn-outline-light'}`} onClick={() => setTab('notes')}>
              筆記與標籤 ({stats.total_notes})
            </button>
          </div>
        </div>
      </nav>

      <main className="container my-4 flex-grow-1">
        {/* KPI 儀表板 */}
        <div className="row g-3 mb-4">
          {[
            { label: '待複習卡片', value: stats.due_cards, color: '#E36414' },
            { label: '累計筆記數', value: stats.total_notes, color: '#0F4C5C' },
            { label: '總回想卡片', value: stats.total_cards, color: '#0F4C5C' },
            { label: '本週複習次數', value: stats.weekly_reviews, color: '#198754' },
          ].map((item) => (
            <div className="col-6 col-md-3" key={item.label}>
              <div className="card shadow-sm border-0 h-100">
                <div className="card-body">
                  <div className="text-muted small">{item.label}</div>
                  <div className="fs-3 fw-bold" style={{ color: item.color }}>{item.value}</div>
                </div>
              </div>
            </div>
          ))}
        </div>

        {statusMsg && <div className="alert alert-info py-2">{statusMsg}</div>}

        {/* 分頁 1：今日複習 */}
        {tab === 'review' && (
          <div className="card shadow-sm border-0">
            <div className="card-body p-4 text-center">
              {currentCard ? (
                <>
                  <span className="badge bg-secondary mb-3">來源筆記：{currentCard.note_title}</span>
                  <h4 className="mb-4">{currentCard.question}</h4>
                  {!flipped ? (
                    <button className="btn btn-primary px-4" style={{ backgroundColor: '#0F4C5C', borderColor: '#0F4C5C' }} onClick={() => setFlipped(true)}>
                      顯示答案
                    </button>
                  ) : (
                    <div className="mt-3">
                      <div className="p-3 bg-light rounded border mb-4 text-start">
                        <strong>參考答案：</strong>
                        <p className="mb-0 mt-1">{currentCard.answer}</p>
                      </div>
                      <p className="text-muted small mb-2">請評估本次回想熟悉度（SM-2 自動計算下次複習日）：</p>
                      <div className="d-flex justify-content-center flex-wrap gap-2">
                        <button className="btn btn-outline-danger" onClick={() => handleReview(currentCard.id, 0)}>忘記 (1天後)</button>
                        <button className="btn btn-outline-warning" onClick={() => handleReview(currentCard.id, 3)}>困難</button>
                        <button className="btn btn-outline-primary" onClick={() => handleReview(currentCard.id, 4)}>良好</button>
                        <button className="btn btn-success" onClick={() => handleReview(currentCard.id, 5)}>簡單</button>
                      </div>
                    </div>
                  )}
                </>
              ) : (
                <div className="py-4">
                  <h5>太棒了！目前所有到期卡片都已複習完成。</h5>
                  <p className="text-muted mb-3">你可以新增課堂筆記，讓 AI 為你生成新的主動回想問答卡。</p>
                  <button className="btn btn-warning" onClick={() => setTab('create')}>立即新增筆記</button>
                </div>
              )}
            </div>
          </div>
        )}

        {/* 分頁 2：新增筆記 */}
        {tab === 'create' && (
          <div className="card shadow-sm border-0">
            <div className="card-body p-4">
              <h5 className="mb-3">新增學習筆記（AI 自動生成回想卡片與知識標籤）</h5>
              <form onSubmit={handleCreateNote}>
                <div className="mb-3">
                  <label className="form-label">筆記標題</label>
                  <input type="text" className="form-control" value={title} onChange={(e) => setTitle(e.target.value)} placeholder="例如：資料庫正規化 1NF–3NF" required />
                </div>
                <div className="mb-3">
                  <label className="form-label">筆記內容</label>
                  <textarea className="form-control" rows="6" value={content} onChange={(e) => setContent(e.target.value)} placeholder="貼上上課重點、文章段落或個人摘要..." required />
                </div>
                <button type="submit" className="btn btn-primary" style={{ backgroundColor: '#0F4C5C', borderColor: '#0F4C5C' }} disabled={submitting}>
                  {submitting ? 'AI 生成中...' : '儲存並生成回想卡片'}
                </button>
              </form>
            </div>
          </div>
        )}

        {/* 分頁 3：筆記列表與知識標籤 */}
        {tab === 'notes' && (
          <div className="row g-4">
            <div className="col-md-4">
              <div className="card shadow-sm border-0">
                <div className="card-body">
                  <h6 className="fw-bold mb-3">知識標籤篩選</h6>
                  <div className="d-flex flex-wrap gap-2">
                    {stats.tags.map((t) => (
                      <button
                        key={t.name}
                        className={`btn btn-sm ${selectedTag === t.name ? 'btn-warning' : 'btn-outline-secondary'}`}
                        onClick={() => handleFilterTag(t.name)}
                      >
                        #{t.name} ({t.count})
                      </button>
                    ))}
                  </div>
                </div>
              </div>
            </div>
            <div className="col-md-8">
              {notes.map((note) => (
                <div className="card shadow-sm border-0 mb-3" key={note.id}>
                  <div className="card-body">
                    <div className="d-flex justify-content-between align-items-start">
                      <h5 className="card-title mb-1">{note.title}</h5>
                      <span className="badge bg-info text-dark">{note.card_count} 張卡片</span>
                    </div>
                    <p className="text-muted small mb-2">{note.summary}</p>
                    <p className="card-text">{note.content}</p>
                    <div className="d-flex flex-wrap gap-1">
                      {(note.tags || []).map((tag) => (
                        <span key={tag} className="badge bg-light text-dark border">#{tag}</span>
                      ))}
                    </div>
                  </div>
                </div>
              ))}
            </div>
          </div>
        )}
      </main>
    </div>
  );
}
