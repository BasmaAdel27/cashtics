#!/bin/bash

# Wait-for-it script to ensure services are ready
# Usage: ./wait-for-it.sh host:port [host:port] -- command

set -e

TIMEOUT=60
QUIET=0
HOSTS=()

usage() {
    cat << USAGE >&2
Usage:
    $0 host:port [-t timeout] [-- command args]
    -t TIMEOUT      Timeout in seconds, zero for no timeout
    -q              Don't output any status messages
    -- COMMAND ARGS Execute command with args after the test finishes
USAGE
    exit 1
}

wait_for() {
    local host=$1
    local port=$2
    local timeout=$3
    
    if [ $QUIET -ne 1 ]; then echo "Waiting for $host:$port"; fi
    
    local start_time=$(date +%s)
    while :; do
        if nc -z "$host" "$port" > /dev/null 2>&1; then
            if [ $QUIET -ne 1 ]; then echo "$host:$port is available"; fi
            return 0
        fi
        
        local current_time=$(date +%s)
        local elapsed=$((current_time - start_time))
        
        if [ $timeout -gt 0 ] && [ $elapsed -ge $timeout ]; then
            if [ $QUIET -ne 1 ]; then echo "Timeout waiting for $host:$port"; fi
            return 1
        fi
        
        sleep 1
    done
}

# Parse arguments
while [[ $# -gt 0 ]]; do
    case $1 in
        -t)
            TIMEOUT="$2"
            shift 2
            ;;
        -q)
            QUIET=1
            shift
            ;;
        --)
            shift
            break
            ;;
        *)
            if [[ "$1" =~ ^[^:]+:[0-9]+$ ]]; then
                HOSTS+=("$1")
            else
                echo "Invalid format: $1" >&2
                usage
            fi
            shift
            ;;
    esac
done

# Check if nc (netcat) is available
if ! command -v nc > /dev/null 2>&1; then
    echo "Error: netcat (nc) is required but not installed." >&2
    exit 1
fi

# Wait for all hosts
for host_port in "${HOSTS[@]}"; do
    IFS=':' read -r host port <<< "$host_port"
    wait_for "$host" "$port" "$TIMEOUT"
done

# Execute command if provided
if [ $# -gt 0 ]; then
    exec "$@"
fi
