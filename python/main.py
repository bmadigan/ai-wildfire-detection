#!/usr/bin/env python3
"""
WildFire Alert System - Python AI Operations
Entry point for PHP-Python bridge via command-line JSON communication

Compatible with both:
1. bmadigan/overpass: python3 main.py <operation> <json_data>
2. Custom stdin: reads JSON from stdin
"""

import json
import sys
from operations import (
    embed_text,
    embed_batch,
    vector_search,
    rerank_results,
    moderate_content
)


def main():
    """Main entry point - supports command-line args or stdin JSON"""
    try:
        # Check if using Overpass format (command-line arguments)
        if len(sys.argv) >= 3:
            operation = sys.argv[1]
            payload = json.loads(sys.argv[2])
        # Otherwise use stdin format
        else:
            request = json.loads(sys.stdin.read())
            operation = request.get('operation')
            payload = request.get('payload', {})

        # Route to appropriate operation
        if operation == 'embed':
            result = embed_text(payload['text'])
        elif operation == 'embed_batch':
            result = embed_batch(payload['texts'])
        elif operation == 'vector_search':
            result = vector_search(
                payload['query_vector'],
                payload.get('k', 10),
                payload.get('filters', {})
            )
        elif operation == 'rerank':
            result = rerank_results(
                payload['candidates'],
                payload['query_text']
            )
        elif operation == 'moderate':
            result = moderate_content(
                payload['text'],
                payload.get('check_type', 'input')
            )
        elif operation == 'health':
            result = {'status': 'healthy', 'models_loaded': True}
        else:
            result = {'error': f'Unknown operation: {operation}'}

        # Format response for Overpass compatibility
        if len(sys.argv) >= 3:
            # Overpass format expects 'data' key
            response = {
                'success': True,
                'data': {'result': result}
            }
        else:
            # Legacy format
            response = {
                'success': True,
                'result': result
            }

    except Exception as e:
        # Return error response (same for both formats)
        response = {
            'success': False,
            'error': str(e),
            'error_type': type(e).__name__
        }

    # Write JSON response to stdout
    print(json.dumps(response))
    sys.stdout.flush()


if __name__ == '__main__':
    main()
