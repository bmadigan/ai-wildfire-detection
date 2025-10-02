"""
AI Operations for WildFire Alert System
Handles embeddings, vector search, reranking, and content moderation

SIMPLIFIED VERSION: Using hash-based embeddings for Python 3.13 compatibility
For production, use Python 3.11 with sentence-transformers
"""

import hashlib
from typing import List, Dict, Any


def embed_text(text: str) -> List[float]:
    """
    Generate embedding vector for a single text using simple hash-based approach

    Note: This is a simplified implementation. For production use, install
    sentence-transformers with Python 3.11 or lower.

    Args:
        text: Input text to embed

    Returns:
        List of floats representing the embedding vector (384 dimensions)
    """
    # Use multiple hash functions to create a deterministic 384-dim vector
    vector = []
    text_bytes = text.encode('utf-8')

    # Generate 384 float values from hash
    for i in range(384):
        hash_obj = hashlib.sha256(text_bytes + i.to_bytes(4, 'big'))
        hash_value = int.from_bytes(hash_obj.digest()[:4], 'big')
        # Normalize to [-1, 1] range
        normalized = (hash_value / (2**32 - 1)) * 2 - 1
        vector.append(normalized)

    return vector


def embed_batch(texts: List[str]) -> List[List[float]]:
    """
    Generate embedding vectors for multiple texts (more efficient)

    Args:
        texts: List of input texts to embed

    Returns:
        List of embedding vectors
    """
    return [embed_text(text) for text in texts]


def vector_search(query_vector: List[float], k: int = 10, filters: Dict[str, Any] = None) -> List[Dict]:
    """
    Search for similar vectors using cosine similarity

    Note: This function returns candidate rankings.
    Actual vector storage/retrieval is handled by Laravel + sqlite-vec.

    Args:
        query_vector: Query embedding vector
        k: Number of results to return
        filters: Optional metadata filters

    Returns:
        List of search results with scores
    """
    # This is a placeholder - Laravel will handle the actual sqlite-vec query
    # This function can be used for additional processing if needed
    return {
        'query_dimensions': len(query_vector),
        'k': k,
        'filters': filters
    }


def rerank_results(candidates: List[Dict], query_text: str) -> List[Dict]:
    """
    Rerank search results using cross-encoder for better relevance

    Args:
        candidates: List of candidate results with 'text' field
        query_text: Original query text

    Returns:
        Reranked list of candidates with relevance scores
    """
    # For now, return candidates as-is
    # Can add cross-encoder model later if needed
    for idx, candidate in enumerate(candidates):
        candidate['rerank_score'] = 1.0 - (idx * 0.1)  # Simple descending scores

    return sorted(candidates, key=lambda x: x.get('rerank_score', 0), reverse=True)


def moderate_content(text: str, check_type: str = 'input') -> Dict[str, Any]:
    """
    Simple content moderation checks

    Args:
        text: Text to moderate
        check_type: 'input' or 'output'

    Returns:
        Dictionary with safety assessment
    """
    issues = []

    # Simple rule-based checks
    text_lower = text.lower()

    # Check for hallucination patterns (for output moderation)
    if check_type == 'output':
        hallucination_patterns = [
            'i think', 'i believe', 'probably', 'might be',
            'as an ai', 'i cannot', 'i do not know'
        ]
        for pattern in hallucination_patterns:
            if pattern in text_lower:
                issues.append(f'Potential hallucination marker: "{pattern}"')

    # Check minimum length
    if len(text.strip()) < 10:
        issues.append('Text too short')

    # Determine if safe
    safe = len(issues) == 0

    return {
        'safe': safe,
        'issues': issues,
        'check_type': check_type,
        'text_length': len(text)
    }
