#!/bin/bash

# Main deployment script - wrapper for infrastructure and application deployment

set -e

# Colors for output
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
NC='\033[0m' # No Color

echo -e "${GREEN}Cashtics Deployment Script${NC}"
echo -e "${GREEN}=========================${NC}"
echo ""
echo "This script helps you deploy your Laravel application to AWS Elastic Beanstalk."
echo "You can choose to deploy infrastructure, application, or both."
echo ""

# Check if required tools are installed
command -v docker >/dev/null 2>&1 || { echo -e "${RED}Docker is required but not installed. Aborting.${NC}" >&2; exit 1; }
command -v aws >/dev/null 2>&1 || { echo -e "${RED}AWS CLI is required but not installed. Aborting.${NC}" >&2; exit 1; }
command -v terraform >/dev/null 2>&1 || { echo -e "${RED}Terraform is required but not installed. Aborting.${NC}" >&2; exit 1; }
command -v jq >/dev/null 2>&1 || { echo -e "${RED}jq is required but not installed. Please install it first.${NC}" >&2; exit 1; }

# Check if infrastructure outputs exist
if [ -f "infrastructure-outputs.json" ]; then
    echo -e "${GREEN}✓ Infrastructure appears to be already deployed${NC}"
    INFRA_EXISTS=true
else
    echo -e "${YELLOW}⚠ Infrastructure not found - you'll need to deploy it first${NC}"
    INFRA_EXISTS=false
fi

echo ""
echo "Choose deployment option:"
echo "1) Deploy infrastructure only"
echo "2) Deploy application only (requires infrastructure)"
echo "3) Deploy both infrastructure and application"
echo "4) Exit"
echo ""
echo -n "Enter your choice (1-4): "
read -r choice

case $choice in
    1)
        echo -e "${GREEN}Deploying infrastructure...${NC}"
        ./deploy-infra.sh
        ;;
    2)
        if [ "$INFRA_EXISTS" = false ]; then
            echo -e "${RED}Error: Infrastructure must be deployed first. Run option 1 or 3.${NC}"
            exit 1
        fi
        echo -e "${GREEN}Deploying application...${NC}"
        ./deploy-app.sh
        ;;
    3)
        echo -e "${GREEN}Deploying infrastructure and application...${NC}"
        ./deploy-infra.sh
        if [ $? -eq 0 ]; then
            echo -e "${GREEN}Infrastructure deployment completed. Now deploying application...${NC}"
            ./deploy-app.sh
        else
            echo -e "${RED}Infrastructure deployment failed. Application deployment skipped.${NC}"
            exit 1
        fi
        ;;
    4)
        echo -e "${YELLOW}Deployment cancelled.${NC}"
        exit 0
        ;;
    *)
        echo -e "${RED}Invalid choice. Please run the script again.${NC}"
        exit 1
        ;;
esac

echo ""
echo -e "${GREEN}Deployment process completed!${NC}"
